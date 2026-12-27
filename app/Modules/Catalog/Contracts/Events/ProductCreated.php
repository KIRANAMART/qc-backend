<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/** A master product was added, often still as a draft. */
final readonly class ProductCreated implements OutboxEvent
{
    public const TYPE = 'catalog.product_created.v1';

    public function __construct(public ProductSnapshot $product) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return $this->product->toArray();
    }
}
