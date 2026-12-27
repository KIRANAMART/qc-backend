<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

/** The place whose products and prices a visitor sees (KAN-372). */
final readonly class ShopPlace
{
    public function __construct(
        public ShopPlaceKind $kind,
        /** Of the visitor's own place for the kind delivers, else of the store that is shown instead. */
        public Serviceability $serviceability,
    ) {}
}
