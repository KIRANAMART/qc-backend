<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

/** The form "Set price". */
final readonly class TypedPrice
{
    /**
     * @param  int  $version  of the price in this store, 0 when it had none
     * @param  list<string>  $alsoStoreIds  other stores that get the same
     * @param  int|null  $pricePaise  null = leave the price, only the buying cost changes
     * @param  bool  $hasCost  false = leave the buying cost
     */
    public function __construct(
        public string $storeId,
        public int $version,
        public array $alsoStoreIds,
        public ?int $pricePaise,
        public bool $hasCost,
        public ?int $costPaise,
        public ?string $note,
        public bool $confirmUnusual,
    ) {}
}
