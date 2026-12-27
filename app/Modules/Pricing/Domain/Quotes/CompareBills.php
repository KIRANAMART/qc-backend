<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Quotes;

use App\Modules\Pricing\Contracts\Quotes\Bill;
use App\Modules\Pricing\Contracts\Quotes\ChangeKind;
use App\Modules\Pricing\Contracts\Quotes\QuoteChange;
use App\Modules\Pricing\Contracts\Quotes\QuoteChanges;
use App\Modules\Pricing\Contracts\Quotes\QuoteLine;

/** Tells what changed since the customer saw the prices last, and if they have to say yes. */
final class CompareBills
{
    /**
     * @param  list<array{QuoteLine, int}>  $lines  items on the bill, each with the price the customer saw
     * @param  Bill  $before  the cart of now with the prices and fees the customer saw
     */
    public static function changes(array $lines, Bill $before, Bill $now): QuoteChanges
    {
        $changes = [
            new QuoteChange(ChangeKind::DeliveryFee, null, null, $before->deliveryFeePaise, $now->deliveryFeePaise),
            new QuoteChange(ChangeKind::SmallCartFee, null, null, $before->smallCartFeePaise, $now->smallCartFeePaise),
            new QuoteChange(ChangeKind::HandlingFee, null, null, $before->handlingFeePaise, $now->handlingFeePaise),
        ];
        foreach ($lines as [$line, $seenPaise]) {
            $changes[] = new QuoteChange(ChangeKind::Item, $line->packSizeId, $line->listingId, $seenPaise, (int) $line->pricePaise);
        }
        $changes = array_values(array_filter($changes, fn (QuoteChange $change): bool => $change->differencePaise() !== 0));
        $rank = fn (QuoteChange $change): array => [
            $change->differencePaise() < 0 ? 2 : ($change->kind === ChangeKind::Item ? 1 : 0),
            -abs($change->differencePaise()),
        ];
        usort($changes, fn (QuoteChange $a, QuoteChange $b): int => $rank($a) <=> $rank($b));

        return new QuoteChanges(
            changes: $changes,
            toPayBeforePaise: $before->toPayPaise,
            // A cheaper item can cost more in the end, when delivery is not free any more or the coupon needs a bigger cart.
            needsYes: $now->toPayPaise > $before->toPayPaise || array_any($changes, fn (QuoteChange $change): bool => $change->differencePaise() > 0),
        );
    }
}
