<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Shop\LoadRange;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;

/**
 * GET /customer/v1/catalog/search/popular: what is searched most at this store in 7 days, filled up with the starter
 * list. Only words with something in stock here. Nobody can pay to be in it.
 */
final class ListPopularWords
{
    private const MAX = 8;

    private const MIN_VISITORS = 20;

    private const SECONDS = 3600;

    /** @param  list<string>  $starterWords */
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly AnswerSearch $answer,
        private readonly BlockedWords $blocked,
        private readonly Repository $cache,
        private readonly array $starterWords,
    ) {}

    /** @return list<string> best first */
    public function __invoke(ShopPlace $place): array
    {
        /** @var list<string> $words */
        $words = $this->cache->remember(self::key($place), self::SECONDS, fn (): array => $this->load($place->serviceability));

        return $words;
    }

    /** @return list<string> without working them out; empty until somebody asked for the list */
    public function known(ShopPlace $place): array
    {
        /** @var list<string> $words */
        $words = $this->cache->get(self::key($place), []);

        return $words;
    }

    private static function key(ShopPlace $place): string
    {
        return 'catalog.search.popular.v1.'.LoadRange::placeKey($place->serviceability);
    }

    /** @return list<string> */
    private function load(Serviceability $place): array
    {
        $tree = ($this->tree)();
        $words = [];
        foreach (array_unique([...$this->mostSearched($place), ...$this->starterWords]) as $word) {
            if (! $this->blocked->in($word)) {
                $answer = ($this->answer)($place, $tree, $word);
                if ($answer->outcome === SearchOutcome::Found && array_any($answer->hits, fn (SearchHit $hit): bool => $hit->item->inStock)) {
                    $words[] = $word;
                }
            }
            if (count($words) === self::MAX) {
                break;
            }
        }

        return $words;
    }

    /** @return list<string> more than needed, because some may be blocked or sold out */
    private function mostSearched(Serviceability $place): array
    {
        return $place->store === null ? [] : array_values(DB::table('catalog.search_counts')
            ->where('store_id', $place->store->id)
            ->where('day', '>', now('Asia/Kolkata')->subDays(CountSearch::DAYS)->toDateString())
            ->groupBy('words')
            ->havingRaw('sum(visitors) >= ?', [self::MIN_VISITORS])
            ->orderByRaw('sum(visitors) desc, words')
            ->limit(self::MAX * 3)
            ->pluck('words')->all());
    }
}
