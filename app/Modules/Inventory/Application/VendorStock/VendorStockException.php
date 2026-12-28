<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Http\Api\ProblemException;
use App\Modules\Inventory\Domain\Models\StockItem;

/** Business rule errors of the stock of vendors (docs/vendor-stock.md). The messages are for the vendor. */
final class VendorStockException extends ProblemException
{
    /** @return array{on_hand: int|null, reserved: int} */
    private static function numbers(StockItem $item): array
    {
        return ['on_hand' => $item->counted_at === null ? null : $item->on_hand, 'reserved' => $item->reserved];
    }

    /** Also for a product of another vendor. */
    public static function listingNotFound(): self
    {
        return new self(404, 'LISTING_NOT_FOUND', 'This product is not on your list any more.');
    }

    public static function countedByUs(): self
    {
        return new self(409, 'STOCK_COUNTED_BY_US', 'Your stock is in our dark stores, so our staff count it. You can only set the low stock level.');
    }

    public static function stopped(string $because): self
    {
        return new self(409, 'LISTING_STOPPED', 'We took this product off sale, so its stock can\'t be changed.', extensions: ['stopped_because' => $because]);
    }

    public static function notCounted(): self
    {
        return new self(409, 'STOCK_NOT_COUNTED', 'This product has no stock number yet. Type how many are on the shelf first.');
    }

    public static function changedMeanwhile(StockItem $item): self
    {
        return new self(409, 'STOCK_CHANGED', "The stock changed while you were typing, it is {$item->on_hand} now. Check the shelf and save again.", extensions: self::numbers($item));
    }

    public static function belowReserved(StockItem $item): self
    {
        return new self(409, 'STOCK_BELOW_RESERVED', self::belowReservedText($item->reserved), extensions: self::numbers($item));
    }

    public static function belowReservedText(int $reserved): string
    {
        return $reserved === 1 ? '1 is in an open order. Type 1 or more.' : "{$reserved} are in open orders. Type {$reserved} or more.";
    }

    public static function needsConfirmation(StockItem $item, int $wanted): self
    {
        return new self(409, 'STOCK_NEEDS_CONFIRMATION', 'That is '.number_format($wanted - $item->on_hand).' more than before. If it is right, send it again with confirm_unusual.', extensions: self::numbers($item));
    }

    public static function tooMany(int $most): self
    {
        return new self(409, 'STOCK_TOO_LARGE', 'One product can have up to '.number_format($most).' pieces at a location.', extensions: ['max' => $most]);
    }

    public static function keyReused(): self
    {
        return new self(409, 'IDEMPOTENCY_KEY_REUSED', 'This key belongs to other goods. Use a new one.');
    }

    public static function undoTooLate(): self
    {
        return new self(409, 'GOODS_UNDO_TOO_LATE', 'The number was changed since, or it is too long ago. Type the right number instead.');
    }

    public static function goodsSold(StockItem $item): self
    {
        return new self(409, 'GOODS_IN_ORDERS', 'Some of these pieces are in orders already, so they can\'t be taken back.', extensions: self::numbers($item));
    }
}
