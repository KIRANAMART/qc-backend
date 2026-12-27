<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Settings;

/** What delivery costs, by the item total: selling prices with GST, before a coupon and before fees. */
final readonly class DeliveryFees
{
    /**
     * @param  non-empty-list<array{from_paise: int, fee_paise: int}>  $slabs  the first starts at 0, each one above the one before
     * @param  int|null  $freeFromPaise  null = never free
     */
    public function __construct(
        public array $slabs,
        public ?int $freeFromPaise,
    ) {}

    /** @param  array{slabs: non-empty-list<array{from_paise: int, fee_paise: int}>, free_from_paise: int|null}  $values */
    public static function fromArray(array $values): self
    {
        // jsonb does not keep the order of keys.
        return new self(array_map(fn (array $slab): array => ['from_paise' => $slab['from_paise'], 'fee_paise' => $slab['fee_paise']], $values['slabs']), $values['free_from_paise']);
    }

    /** @return array{slabs: non-empty-list<array{from_paise: int, fee_paise: int}>, free_from_paise: int|null} */
    public function toArray(): array
    {
        return ['slabs' => $this->slabs, 'free_from_paise' => $this->freeFromPaise];
    }
}
