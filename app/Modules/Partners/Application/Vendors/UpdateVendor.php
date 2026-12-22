<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Domain\Enums\VendorEventType;
use App\Modules\Partners\Domain\Models\Vendor;
use Illuminate\Support\Facades\DB;

/**
 * PATCH /admin/v1/partners/vendors/{id}: shop name, what it sells, shop contact and delivery mode. The rest was
 * checked with documents and can't change here. Works for a suspended vendor too.
 */
final class UpdateVendor
{
    public function __construct(
        private readonly VendorRules $rules,
        private readonly VendorAudit $audit,
        private readonly RecordVendorEvent $event,
        private readonly TellVendorOwner $tell,
    ) {}

    /** @param  int  $version  the version the editor loaded */
    public function __invoke(Vendor $vendor, VendorData $data, int $version): Vendor
    {
        return DB::transaction(function () use ($vendor, $data, $version): Vendor {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);

            if ($vendor->version !== $version) {
                throw VendorException::changedByOthers();
            }

            $this->rules->check($vendor, $data);

            $before = VendorAudit::snapshot($vendor);
            $vendor->fill($data->toArray());
            $after = VendorAudit::snapshot($vendor);
            $changed = array_keys(array_filter($after, fn (mixed $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed === []) {
                return $vendor;
            }

            $vendor->version++;
            $vendor->save();

            ($this->event)($vendor, VendorEventType::Edited, changedFields: $changed);
            $this->audit->record('updated', $vendor, $before, $after);

            if (in_array('delivery_mode', $changed, true)) {
                if (! $vendor->delivery_mode->usesOwnLocations()) {
                    $this->switchOffLocations($vendor);
                }
                $this->tell->deliveryChanged($vendor);
            }

            return $vendor;
        });
    }

    /** So they don't take orders again by themselves when the vendor later sells from its own shops again. */
    private function switchOffLocations(Vendor $vendor): void
    {
        $vendor->locations()->where('switched_on', true)->update([
            'switched_on' => false, 'switched_at' => now(), 'switched_by_id' => null, 'switched_by_name' => null,
        ]);
    }
}
