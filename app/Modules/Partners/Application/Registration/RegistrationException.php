<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Http\Api\ProblemException;
use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;

/** Errors of vendor registration (problem+json codes). The vendor reads them: no staff names in here. */
final class RegistrationException extends ProblemException
{
    /** Told only after the right code, so nobody can test which numbers are vendors. */
    public static function alreadyVendor(): self
    {
        return new self(409, 'VENDOR_LOGIN_EXISTS', 'This number already has a KiranaMart vendor login. Sign in instead.');
    }

    public static function notEditable(VendorApplicationStatus $status): self
    {
        return $status->isFinal()
            ? new self(409, 'VENDOR_APPLICATION_ALREADY_DECIDED', 'This application is already decided. You can\'t change it.')
            : new self(409, 'VENDOR_APPLICATION_ALREADY_SUBMITTED', 'This application was sent already. You can\'t change it while we check it.');
    }

    public static function itemLocked(ChangeItem $item): self
    {
        return new self(409, 'VENDOR_APPLICATION_ITEM_LOCKED', "{$item->label()} can't be changed now. Change only what we asked for.", extensions: ['item' => $item->value]);
    }

    /** @param  non-empty-list<array{step: string, item: string, field: string, message: string}>  $missing */
    public static function incomplete(array $missing): self
    {
        $count = count($missing);

        return new self(409, 'VENDOR_APPLICATION_INCOMPLETE', $count === 1 ? '1 thing is missing.' : "{$count} things are missing.", extensions: ['missing' => $missing]);
    }

    /** @param  non-empty-list<ChangeItem>  $items */
    public static function notAllFixed(array $items): self
    {
        $count = count($items);

        return new self(409, 'VENDOR_APPLICATION_NOT_ALL_FIXED', "{$count} left to fix.", extensions: ['items' => array_column($items, 'value')]);
    }

    public static function notRejected(): self
    {
        return new self(409, 'VENDOR_APPLICATION_NOT_REJECTED', 'You can start a new application only after the last one was rejected.');
    }
}
