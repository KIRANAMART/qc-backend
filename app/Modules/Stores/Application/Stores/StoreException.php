<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Http\Api\ProblemException;
use App\Modules\Stores\Domain\Enums\StoreStatus;

/** Business rule errors of dark stores (problem+json codes, doc 07). */
final class StoreException extends ProblemException
{
    public static function changedByOthers(): self
    {
        return new self(409, 'STORE_VERSION_CONFLICT', 'This store was updated by someone else. Reload it and try again.');
    }

    public static function setupMissing(StoreSetup $setup): self
    {
        $missing = match (true) {
            $setup->timings => 'a service area',
            $setup->serviceArea => 'timings',
            default => 'a service area and timings',
        };

        return new self(409, 'STORE_NOT_READY', "Add {$missing} first.");
    }

    /** Someone else used the switch first. */
    public static function alreadyIn(StoreStatus $status, ?string $by): self
    {
        $verb = $status === StoreStatus::Open ? 'opened' : 'closed';

        return new self(409, $status === StoreStatus::Open ? 'STORE_ALREADY_OPEN' : 'STORE_ALREADY_CLOSED',
            $by === null ? "This store is already {$status->value}." : "{$by} already {$verb} this store.");
    }

    public static function neverOpened(): self
    {
        return new self(409, 'STORE_NOT_OPEN', 'This store was never opened, so it can not be closed.');
    }
}
