<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Identity\Contracts\VendorPerson;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Pricing\Domain\Enums\MrpRejectReason;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Support\Money\Rupees;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** SMS to the owner after the commit, one per vendor. An SMS that fails never undoes a price. */
final class TellVendorAboutPrices
{
    public function __construct(
        private readonly SmsSender $sms,
        private readonly FindsVendorPeople $people,
    ) {}

    /** @param  list<VendorPriceWrite>  $writes */
    public function lowered(array $writes): void
    {
        $byVendor = [];
        foreach ($writes as $write) {
            $byVendor[$write->listing->vendorId][] = $write;
        }
        foreach ($byVendor as $vendorId => $own) {
            $what = Str::limit($own[0]->listing->label, 50, '...');
            $this->send((string) $vendorId, null, "KiranaMart: the MRP of {$what} is now ".Rupees::text($own[0]->pricePaise).'. Your price was higher, so we lowered it. See Prices in the vendor portal.');
        }
    }

    public function mrpApproved(MrpRequest $request, string $label): void
    {
        $this->send($request->vendor_id, $request->sent_by_id, 'KiranaMart: the new MRP of '.Str::limit($label, 50, '...').' is '.Rupees::text($request->mrp_paise).'. You can raise your price in the vendor portal.');
    }

    public function mrpRejected(MrpRequest $request, string $label, MrpRejectReason $reason): void
    {
        $this->send($request->vendor_id, $request->sent_by_id, 'KiranaMart: the new MRP of '.Str::limit($label, 50, '...')." was not accepted. Reason: {$reason->label()}. See the vendor portal.");
    }

    private function send(string $vendorId, ?string $personId, string $text): void
    {
        $phones = array_unique(array_map(fn (VendorPerson $person): string => $person->phone, array_filter(
            $this->people->ofVendor($vendorId),
            fn (VendorPerson $person): bool => $person->status === 'active' && ($person->role === 'owner' || $person->id === $personId),
        )));
        DB::afterCommit(function () use ($phones, $text): void {
            foreach ($phones as $phone) {
                rescue(fn () => $this->sms->send($phone, $text));
            }
        });
    }
}
