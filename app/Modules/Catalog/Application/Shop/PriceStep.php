<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

/** A price range in paise, both ends included: "0-4999", "10000-". The text itself is the filter, so it works in an old link too. */
final readonly class PriceStep
{
    public const PATTERN = '/\A(\d{1,9})-(\d{1,9})?\z/';

    /** Round prices a step can end at, in paise. */
    private const LADDER = [2000, 5000, 10000, 20000, 50000, 100000, 200000, 500000];

    private function __construct(
        public int $from,
        public ?int $to,
    ) {}

    public static function fromText(string $text): self
    {
        preg_match(self::PATTERN, $text, $part);

        return new self((int) ($part[1] ?? 0), isset($part[2]) ? (int) $part[2] : null);
    }

    public function text(): string
    {
        return "{$this->from}-{$this->to}";
    }

    public function has(int $paise): bool
    {
        return $paise >= $this->from && ($this->to === null || $paise <= $this->to);
    }

    /**
     * Up to four steps with about the same number of products, none of them empty.
     *
     * @param  list<int>  $prices  in paise
     * @return list<self>
     */
    public static function for(array $prices): array
    {
        if ($prices === []) {
            return [];
        }
        sort($prices);

        $ends = [];
        foreach ([0.25, 0.5, 0.75] as $part) {
            $price = $prices[(int) floor($part * (count($prices) - 1))];
            $ends[] = array_find(self::LADDER, fn (int $end): bool => $end > $price);
        }
        // The last step must have a product too.
        $ends = array_values(array_unique(array_filter($ends, fn (?int $end): bool => $end !== null && $end <= $prices[count($prices) - 1])));

        $steps = [];
        $from = 0;
        foreach ($ends as $end) {
            $steps[] = new self($from, $end - 1);
            $from = $end;
        }

        return [...$steps, new self($from, null)];
    }
}
