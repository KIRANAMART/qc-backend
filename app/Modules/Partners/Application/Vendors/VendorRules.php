<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Contracts\CountsOpenVendorOrders;
use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Support\OpeningHours\OpeningCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Rules of the edit form that need the database. Only what changes is checked, so an old value never blocks an edit. */
final class VendorRules
{
    public function __construct(private readonly CountsOpenVendorOrders $orders) {}

    public function check(Vendor $vendor, VendorData $data): void
    {
        $errors = array_filter([
            'shop_name' => $this->nameTaken($vendor, $data->shopName) ? 'This city already has a vendor with this name.' : null,
            'sells' => $this->missingLicence($vendor, $data->sells),
        ]);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($data->deliveryMode !== $vendor->delivery_mode) {
            // An order keeps the mode it was placed with.
            $open = $this->orders->forVendor($vendor->id);
            if ($open > 0) {
                throw VendorException::openOrders($open);
            }
        }
    }

    private function nameTaken(Vendor $vendor, string $name): bool
    {
        if (mb_strtolower($name) === mb_strtolower($vendor->shop_name)) {
            return false;
        }

        // Two vendors of a city can't take the same name at the same moment: the second waits here.
        DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', ["partners.vendor_names.{$vendor->city_id}"]);

        return Vendor::query()
            ->where('city_id', $vendor->city_id)
            ->whereKeyNot($vendor->id)
            ->whereRaw('lower(shop_name) = lower(?)', [$name])
            ->exists();
    }

    /** @param  list<ProductGroup>  $sells */
    private function missingLicence(Vendor $vendor, array $sells): ?string
    {
        $new = array_values(array_filter($sells, fn (ProductGroup $group): bool => ! in_array($group, $vendor->sells, true)));
        $needed = DocumentType::requiredFor($new);
        $today = OpeningCalendar::today();

        if (in_array(DocumentType::DrugLicence, $needed, true)
            && ($vendor->drug_licence_number === null || $vendor->drug_licence_valid_until?->toDateString() < $today)) {
            return 'Basic medicines need a valid drug licence. This vendor has none on file.';
        }

        if (in_array(DocumentType::FssaiLicence, $needed, true)
            && ($vendor->fssai_number === null || $vendor->fssai_valid_until?->toDateString() < $today)) {
            return 'Food needs a valid FSSAI licence. This vendor has none on file.';
        }

        return null;
    }
}
