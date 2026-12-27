<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/** A customer, for lists of other modules (KAN-443). Mask name and phone before staff see them. */
final readonly class CustomerSummary
{
    public function __construct(
        public string $id,
        public ?string $name,
        /** +91XXXXXXXXXX */
        public ?string $phone,
    ) {}
}
