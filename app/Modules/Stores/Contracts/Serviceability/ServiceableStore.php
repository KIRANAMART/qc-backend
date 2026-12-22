<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

/** The store that delivers to a place. */
final readonly class ServiceableStore
{
    public function __construct(
        public string $id,
        public string $name,
        public string $cityId,
    ) {}
}
