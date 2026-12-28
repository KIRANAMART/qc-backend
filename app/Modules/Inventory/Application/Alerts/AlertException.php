<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Inventory\Application\Availability\ShowStock;

/** Business rule errors of "Notify me" (docs/availability.md). */
final class AlertException extends ProblemException
{
    /** @param  'no_location'|'no_store'|'store_closed'|'not_sold_here'  $reason */
    public static function notPossible(string $reason): self
    {
        return new self(409, 'ALERT_NOT_POSSIBLE', 'We can not promise a message for this product at this address now.', extensions: ['reason' => $reason]);
    }

    /** @param  list<Offer>  $offers */
    public static function inStock(array $offers): self
    {
        $offers = array_values(array_filter($offers, fn (Offer $offer): bool => $offer->inStock()));

        return new self(409, 'IN_STOCK', 'It is back. You can add it now.', extensions: ['sellers' => array_map(function (Offer $offer): array {
            $stock = ShowStock::of($offer->stock);

            return ['listing_id' => $offer->listingId, 'open_now' => $offer->openNow, 'state' => $stock->state->value, 'left' => $stock->left, 'most' => $stock->most];
        }, $offers)]);
    }

    public static function limitReached(int $limit): self
    {
        return new self(409, 'ALERT_LIMIT_REACHED', "You already wait for {$limit} products. Turn one off to add this one.", extensions: ['limit' => $limit]);
    }

    public static function noContact(): self
    {
        return new self(409, 'ALERT_NEEDS_CONTACT', 'Confirm your mobile number or email first, so we can reach you.');
    }
}
