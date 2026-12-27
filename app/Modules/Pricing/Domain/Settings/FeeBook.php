<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Settings;

use App\Modules\Pricing\Domain\Enums\FeeKind;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\FeeConfig;
use LogicException;

/**
 * Which fees count at a place: the own ones of the store, else of the city, else the default. The whole set counts, single
 * values are never mixed.
 */
final class FeeBook
{
    /** @var array<string, FeeConfig> */
    private array $sets = [];

    /** @param  iterable<FeeConfig>  $sets */
    public function __construct(iterable $sets)
    {
        foreach ($sets as $set) {
            $this->sets[$this->key($set->kind, $set->scope_type, $set->scope_id)] = $set;
        }
    }

    /** @param  string|null  $storeId  null = no dark store of ours delivers there, only vendors */
    public function for(FeeKind $kind, ?string $storeId, ?string $cityId): FeeConfig
    {
        return ($storeId === null ? null : $this->own($kind, RuleScope::Store, $storeId))
            ?? ($cityId === null ? null : $this->own($kind, RuleScope::City, $cityId))
            ?? $this->own($kind, RuleScope::All, null)
            ?? throw new LogicException("The default {$kind->value} fees are missing. The migration of KAN-442 adds them.");
    }

    public function own(FeeKind $kind, RuleScope $type, ?string $id): ?FeeConfig
    {
        return $this->sets[$this->key($kind, $type, $id)] ?? null;
    }

    private function key(FeeKind $kind, RuleScope $type, ?string $id): string
    {
        return "{$kind->value}.{$type->value}.{$id}";
    }
}
