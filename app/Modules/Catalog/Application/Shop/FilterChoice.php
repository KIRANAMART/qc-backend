<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

final readonly class FilterChoice
{
    public function __construct(
        /** What to send back to pick it. */
        public string $value,
        /** Null for a price: the screen writes "₹50 to ₹99" itself. */
        public ?string $label,
        /** Products left when it is picked next to the choices in the other filters. */
        public int $count,
    ) {}
}
