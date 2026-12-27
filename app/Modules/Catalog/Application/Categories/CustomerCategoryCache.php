<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * The customer tree in the shared cache (Redis), so all API pods clear it together.
 *
 * Each change starts a new "round" and the tree is stored under the round it was read in. A slow reader that read the
 * old tree just before a change then writes it into the old round, where nobody looks any more.
 */
final class CustomerCategoryCache
{
    private const ROUND = 'catalog.categories.customer.round';

    private const TREE = 'catalog.categories.customer.v2.';

    public function __construct(
        private readonly Repository $cache,
        private readonly int $seconds,
    ) {}

    /**
     * @param  Closure(): list<CategoryNode>  $load
     * @return list<CategoryNode>
     */
    public function remember(Closure $load): array
    {
        /** @var list<array{id: string, name: string, slug: string, image: array{id: string, revision: int, alt_text: string|null}|null, children: list<mixed>}> $nodes */
        $nodes = $this->cache->remember(self::TREE.$this->round(), $this->seconds,
            fn (): array => array_map(fn (CategoryNode $node): array => $node->toArray(), $load()));

        return array_map(CategoryNode::fromArray(...), $nodes);
    }

    /** Call it inside the transaction of the change. A rolled back change clears nothing. */
    public function clearAfterCommit(): void
    {
        DB::afterCommit(function (): void {
            try {
                $this->cache->forever(self::ROUND, (string) Str::ulid());
            } catch (Throwable $e) {
                // The change is saved. Without the cache server the old tree lasts until it expires.
                report($e);
            }
        });
    }

    private function round(): string
    {
        $round = $this->cache->get(self::ROUND);
        if (is_string($round)) {
            return $round;
        }

        // First use, or the cache was emptied. add() lets only one of several readers decide.
        $this->cache->add(self::ROUND, (string) Str::ulid(), now()->addYear());
        $round = $this->cache->get(self::ROUND);

        return is_string($round) ? $round : (string) Str::ulid();
    }
}
