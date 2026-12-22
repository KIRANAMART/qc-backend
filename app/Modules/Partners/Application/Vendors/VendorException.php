<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Http\Api\ProblemException;

/** Business rule errors of vendor management (problem+json codes). */
final class VendorException extends ProblemException
{
    public static function alreadySuspended(?string $by): self
    {
        return new self(409, 'VENDOR_ALREADY_SUSPENDED', ($by ?? 'Someone').' already suspended this vendor.');
    }

    public static function notSuspended(?string $by): self
    {
        return new self(409, 'VENDOR_NOT_SUSPENDED', $by === null ? 'This vendor is not suspended.' : "{$by} already reactivated this vendor.");
    }

    public static function changedByOthers(): self
    {
        return new self(409, 'VENDOR_VERSION_CONFLICT', 'Someone else changed this vendor. Reload it and try again.');
    }

    /** The same conflict, in the words of the vendor portal. */
    public static function profileChangedByOthers(): self
    {
        return new self(409, 'VENDOR_VERSION_CONFLICT', 'These details were changed a moment ago. Reload them and try again.');
    }

    public static function openOrders(int $count): self
    {
        $orders = $count === 1 ? '1 order is' : "{$count} orders are";

        return new self(409, 'VENDOR_HAS_OPEN_ORDERS', "Delivery can't change yet: {$orders} still open. Try again when they are finished.");
    }

    public static function inviteWhileSuspended(): self
    {
        return new self(409, 'VENDOR_SUSPENDED', 'This vendor is suspended. Reactivate it before you invite the owner.');
    }
}
