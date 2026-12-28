<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Domain\Enums\CountScope;

/** What to count. */
final readonly class CountChoice
{
    /**
     * @param  list<string>  $categoryIds  only with the scope categories, each with everything below it
     * @param  list<string>  $packSizeIds  only with the scope products
     */
    public function __construct(
        public string $storeId,
        public CountScope $scope,
        public array $categoryIds = [],
        public array $packSizeIds = [],
    ) {}
}
