<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;

/** Business rule errors of a vendor's own product requests (docs/vendor-listings.md). They never name our staff. */
final class VendorRequestException extends ProblemException
{
    public static function tooMany(int $max): self
    {
        return new self(409, 'PRODUCT_REQUEST_LIMIT_REACHED', "You have {$max} requests waiting. Wait for our answer, or take one back.");
    }

    public static function alreadyDecided(VendorProductRequest $request): self
    {
        return new self(409, 'PRODUCT_REQUEST_ALREADY_DECIDED', 'We have just decided on this request, so it can\'t be taken back any more. Reload to see the answer.',
            extensions: ['request_status' => $request->status->value]);
    }

    public static function cantSendAgain(VendorProductRequest $request): self
    {
        return new self(409, 'PRODUCT_REQUEST_CANT_SEND_AGAIN', match ($request->status) {
            ProductRequestStatus::Waiting => 'This request is still waiting. Take it back first to change it.',
            ProductRequestStatus::Approved => 'This request is approved already.',
            default => 'We can\'t sell this product, so it can\'t be sent again.',
        }, extensions: ['request_status' => $request->status->value]);
    }

    public static function alreadySentAgain(VendorProductRequest $next): self
    {
        return new self(409, 'PRODUCT_REQUEST_ALREADY_SENT_AGAIN', "This was sent again already as {$next->displayNumber()}.",
            extensions: ['next' => ['id' => $next->id, 'number' => $next->displayNumber()]]);
    }
}
