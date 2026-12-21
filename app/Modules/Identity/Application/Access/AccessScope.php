<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Domain\Enums\ScopeLevel;

/**
 * A data scope: platform (all cities), city (city ids) or stores (one city + store ids).
 * Used both for what a staff member may see and for where a record lives.
 */
final readonly class AccessScope
{
    /** @var list<string> */
    public array $cityIds;

    /** @var list<string> */
    public array $storeIds;

    /**
     * @param  list<string>  $cityIds
     * @param  list<string>  $storeIds
     */
    public function __construct(
        public ScopeLevel $level,
        array $cityIds = [],
        array $storeIds = [],
    ) {
        $this->cityIds = $level === ScopeLevel::Platform ? [] : self::clean($cityIds);
        $this->storeIds = $level === ScopeLevel::Stores ? self::clean($storeIds) : [];
    }

    public static function platform(): self
    {
        return new self(ScopeLevel::Platform);
    }

    /** Where a single record lives: a store of a city, or the city itself. */
    public static function ofRecord(string $cityId, ?string $storeId): self
    {
        return $storeId === null
            ? new self(ScopeLevel::City, [$cityId])
            : new self(ScopeLevel::Stores, [$cityId], [$storeId]);
    }

    /**
     * True when everything in $other is inside this scope. A city scope covers its cities and their
     * stores; a stores scope covers only its stores. Used for "can I see / assign this?".
     */
    public function covers(self $other): bool
    {
        return match ($this->level) {
            ScopeLevel::Platform => true,
            ScopeLevel::City => $other->level !== ScopeLevel::Platform
                && $other->cityIds !== []
                && array_diff($other->cityIds, $this->cityIds) === [],
            ScopeLevel::Stores => $other->level === ScopeLevel::Stores
                && $other->storeIds !== []
                && array_diff($other->storeIds, $this->storeIds) === [],
        };
    }

    /** @return array{level: string, city_ids: list<string>, store_ids: list<string>} */
    public function toArray(): array
    {
        return ['level' => $this->level->value, 'city_ids' => $this->cityIds, 'store_ids' => $this->storeIds];
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    private static function clean(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }
}
