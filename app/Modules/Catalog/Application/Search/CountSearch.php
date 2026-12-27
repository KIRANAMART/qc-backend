<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Stores\Contracts\Serviceability\ShopPlace;
use App\Modules\Stores\Contracts\Serviceability\ShopPlaceKind;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Counts a search per store and day, for "Popular near you" and to see what customers miss. Nothing about the customer
 * is saved. To count each visitor once in 7 days, the cache keeps a hash of words, store and IP address that long.
 */
final class CountSearch
{
    public const DAYS = 7;

    public function __construct(
        private readonly Repository $cache,
        private readonly string $secret,
    ) {}

    /** @param  string  $visitor  IP address */
    public function __invoke(ShopPlace $place, SearchPage $page, string $visitor): void
    {
        $store = $place->serviceability->store;
        $words = $page->answer->terms->text();
        if (! $page->newSearch || $place->kind !== ShopPlaceKind::Delivers || $store === null || ! self::canBeSaved($words)) {
            return;
        }

        try {
            $seen = hash_hmac('sha256', "{$store->id}|{$words}|{$visitor}", $this->secret);
            $new = $this->cache->add("catalog.search.seen.{$seen}", 1, now()->addDays(self::DAYS)) ? 1 : 0;
            DB::statement(<<<'SQL'
                INSERT INTO catalog.search_counts AS c (store_id, day, words, searches, visitors, without_result) VALUES (?, ?, ?, 1, ?, ?)
                ON CONFLICT (store_id, day, words) DO UPDATE SET searches = c.searches + 1,
                    visitors = c.visitors + excluded.visitors, without_result = c.without_result + excluded.without_result
                SQL, [$store->id, now('Asia/Kolkata')->toDateString(), $words, $new, $page->allProducts === 0 ? 1 : 0]);
        } catch (Throwable $e) {
            // The customer gets the results anyway.
            report($e);
        }
    }

    /** Leaves out what may be a phone number, an address or a pasted text. */
    private static function canBeSaved(string $words): bool
    {
        return mb_strlen($words) <= 40 && substr_count($words, ' ') < 6 && preg_match_all('/\d/', $words) < 6;
    }
}
