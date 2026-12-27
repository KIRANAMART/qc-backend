<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/**
 * A master product changed: its fields, pack sizes, status, or new shop sizes of an image it shows (then "changed" is
 * images and the version stays the same).
 */
final readonly class ProductUpdated implements OutboxEvent
{
    public const TYPE = 'catalog.product_updated.v1';

    /** @param  list<string>  $changed  names of the changed fields, e.g. name, status, pack_sizes, images */
    public function __construct(
        public ProductSnapshot $product,
        public array $changed,
    ) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [...$this->product->toArray(), 'changed' => $this->changed];
    }
}
