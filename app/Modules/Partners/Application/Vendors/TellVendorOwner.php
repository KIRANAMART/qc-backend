<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Domain\Enums\SuspendReason;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Infrastructure\Notifications\VendorNoticeMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * SMS and email to the owner about a decision of our staff, sent after the commit. It goes to the owner's
 * login mobile, not to the shop contact (that may be a landline), and never contains the internal note.
 */
final class TellVendorOwner
{
    public function __construct(
        private readonly SmsSender $sms,
        private readonly FindsVendorPeople $people,
    ) {}

    public function suspended(Vendor $vendor, SuspendReason $reason): void
    {
        $this->send($vendor,
            "KiranaMart: your store {$vendor->shop_name} is paused. Reason: {$reason->label()}. Please contact KiranaMart support.",
            new VendorNoticeMail("Your store {$vendor->shop_name} is paused", [
                "Reason: {$reason->label()}.",
                'Your products are hidden and you get no new orders. You and your staff can\'t sign in to the vendor portal.',
                'Orders that customers already placed are not cancelled. Our team will contact you about them.',
                'Please contact KiranaMart support to solve this.',
            ]));
    }

    public function reactivated(Vendor $vendor): void
    {
        $this->send($vendor,
            "KiranaMart: your store {$vendor->shop_name} is active again. You can sign in with your old password.",
            new VendorNoticeMail("Your store {$vendor->shop_name} is active again", [
                'You and your staff can sign in to the vendor portal with your old passwords.',
                'Your products and locations are back as they were.',
            ]));
    }

    public function deliveryChanged(Vendor $vendor): void
    {
        $mode = $vendor->delivery_mode->label();

        $this->send($vendor,
            "KiranaMart: delivery for your store {$vendor->shop_name} changed to: {$mode}. It starts with your next order.",
            new VendorNoticeMail("Delivery for your store {$vendor->shop_name} changed", [
                "New delivery: {$mode}. It starts with your next order.",
                'If you did not expect this, please contact KiranaMart support.',
            ]));
    }

    private function send(Vendor $vendor, string $text, VendorNoticeMail $mail): void
    {
        $owner = $this->people->ownerOf($vendor->id);
        if ($owner === null) {
            return;
        }

        DB::afterCommit(function () use ($owner, $text, $mail): void {
            $this->sms->send($owner->phone, $text);

            if ($owner->email !== null) {
                Notification::route('mail', $owner->email)->notify($mail);
            }
        });
    }
}
