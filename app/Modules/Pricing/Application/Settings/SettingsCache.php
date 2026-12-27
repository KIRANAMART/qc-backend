<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Settings;

use App\Modules\Pricing\Domain\Models\CodSetting;
use App\Modules\Pricing\Domain\Models\CommissionRate;
use App\Modules\Pricing\Domain\Models\FeeConfig;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * All fees, commission rates and cash settings in the shared cache (Redis), so bills don't read them from the database each
 * time. They are few, so they are kept together.
 *
 * Each change starts a new "round" and the values are stored under the round they were read in: a slow reader that still
 * has the old values writes them into the old round, where nobody looks any more. If clearing fails, the old values last
 * until they expire, at most a minute.
 */
final class SettingsCache
{
    private const ROUND = 'pricing.settings.round';

    private const VALUES = 'pricing.settings.v1.';

    public function __construct(private readonly Repository $cache) {}

    /** @return Collection<int, FeeConfig> */
    public function fees(): Collection
    {
        return FeeConfig::hydrate($this->all()['fees']);
    }

    /** @return Collection<int, CodSetting> */
    public function cod(): Collection
    {
        return CodSetting::hydrate($this->all()['cod']);
    }

    /** @return Collection<int, CommissionRate> */
    public function commission(): Collection
    {
        return CommissionRate::hydrate($this->all()['commission']);
    }

    public function clearAfterCommit(): void
    {
        DB::afterCommit(function (): void {
            // The change is saved; without the cache server it counts a little later.
            rescue(fn () => $this->cache->forever(self::ROUND, (string) Str::ulid()));
        });
    }

    /** @return array{fees: list<array<string, mixed>>, cod: list<array<string, mixed>>, commission: list<array<string, mixed>>} plain columns, as in the database */
    private function all(): array
    {
        $round = $this->cache->get(self::ROUND);

        return $this->cache->remember(self::VALUES.(is_string($round) ? $round : 'first'), (int) config('pricing.settings.cache_seconds'), fn (): array => [
            'fees' => $this->rows(FeeConfig::query()->get()),
            'cod' => $this->rows(CodSetting::query()->get()),
            'commission' => $this->rows(CommissionRate::query()->get()),
        ]);
    }

    /**
     * @param  Collection<int, covariant Model>  $models
     * @return list<array<string, mixed>>
     */
    private function rows(Collection $models): array
    {
        return array_values($models->map(fn (Model $model): array => $model->getAttributes())->all());
    }
}
