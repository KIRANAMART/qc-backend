<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

/** Who of the vendor changes something: the signed-in user, or in a job the one who started the file. */
final readonly class VendorActor
{
    public function __construct(
        public string $id,
        public string $name,
    ) {}
}
