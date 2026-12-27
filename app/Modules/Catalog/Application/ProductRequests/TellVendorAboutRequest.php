<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Domain\Enums\ProductRequestRejectReason;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Identity\Contracts\VendorPerson;
use App\Modules\Notifications\Contracts\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** SMS to the owner and to the person who sent the request, after the commit. An SMS that fails never undoes a decision. */
final class TellVendorAboutRequest
{
    public function __construct(
        private readonly SmsSender $sms,
        private readonly FindsVendorPeople $people,
    ) {}

    public function approved(VendorProductRequest $request, Product $product): void
    {
        $this->send($request, 'KiranaMart: '.$this->short($request->name).' is approved'
            .(mb_strtolower($product->name) === mb_strtolower($request->name) ? '' : ' as '.$this->short($product->name))
            .'. Set price and stock in the vendor portal to start selling.');
    }

    public function rejected(VendorProductRequest $request, ProductRequestRejectReason $reason): void
    {
        $this->send($request, 'KiranaMart: '.$this->short($request->name)." was not added. Reason: {$reason->label()}. "
            .($reason->canSendAgain() ? 'You can correct it and send it again in the vendor portal.' : 'See the vendor portal for details.'));
    }

    private function send(VendorProductRequest $request, string $text): void
    {
        $phones = array_unique(array_map(fn (VendorPerson $person): string => $person->phone, array_filter(
            $this->people->ofVendor($request->vendor_id),
            fn (VendorPerson $person): bool => $person->status === 'active' && ($person->role === 'owner' || $person->id === $request->sent_by_id),
        )));

        DB::afterCommit(function () use ($phones, $text): void {
            foreach ($phones as $phone) {
                rescue(fn () => $this->sms->send($phone, $text));
            }
        });
    }

    private function short(string $name): string
    {
        return Str::limit($name, 50, '...');
    }
}
