<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Pricing\Contracts\Quotes\HeldQuote;
use App\Modules\Pricing\Contracts\Quotes\HeldQuoteEnded;
use App\Modules\Pricing\Contracts\Quotes\HoldsPrices;
use App\Modules\Pricing\Contracts\Quotes\PriceQuote;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;
use LogicException;

/** Bills of the checkout in Redis, for 10 minutes. */
final class KeepQuotes implements HoldsPrices
{
    /** Another number when the stored values change, so a new release never reads old ones. */
    private const KEY = 'pricing.quotes.v1.';

    public function __construct(private readonly Factory $cache) {}

    public function hold(PriceQuote $quote, ?string $customerId): HeldQuote
    {
        if (! $quote->canOrder) {
            throw new LogicException('Only a bill that can be ordered is kept.');
        }
        $minutes = (int) config('pricing.quotes.keep_minutes');
        $held = new HeldQuote(strtolower((string) Str::ulid()), $quote, now()->startOfSecond()->addMinutes($minutes)->toImmutable());
        $this->store()->put(self::KEY.$held->id, [
            'customer_id' => $customerId,
            'expires_at' => $held->expiresAt->getTimestamp(),
            'quote' => StoredQuote::toArray($quote),
        ], $minutes * 60);

        return $held;
    }

    public function find(string $id, ?string $customerId): HeldQuote
    {
        $kept = $this->store()->get(self::KEY.strtolower($id));
        if (! is_array($kept) || $kept['customer_id'] !== $customerId || $kept['expires_at'] <= now()->getTimestamp()) {
            throw new HeldQuoteEnded;
        }

        return new HeldQuote(strtolower($id), StoredQuote::fromArray($kept['quote']), now()->setTimestamp($kept['expires_at'])->toImmutable());
    }

    private function store(): Repository
    {
        return $this->cache->store((string) config('pricing.quotes.store'));
    }
}
