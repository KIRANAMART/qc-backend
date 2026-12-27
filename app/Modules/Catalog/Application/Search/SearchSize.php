<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Domain\Enums\PackUnit;

/** A pack size inside the typed words: "atta 10 kg". */
final readonly class SearchSize
{
    private const PATTERN = '/(?<![\p{L}\d.,])(\d{1,5}(?:\.\d{1,3})?)\s*(?:(kgs?|kilos?|kilograms?)|(gms?|g|grams?)|(ml|millilit(?:er|re)s?)|(ltrs?|l|lit(?:er|re)s?)|(pcs?|pieces?)|(packs?))(?![\p{L}\d])/iu';

    private const UNITS = [2 => PackUnit::Kilogram, PackUnit::Gram, PackUnit::Millilitre, PackUnit::Litre, PackUnit::Piece, PackUnit::Pack];

    public function __construct(
        public float $size,
        public PackUnit $unit,
    ) {}

    /** @return array{self|null, string} the first size and the text without it */
    public static function takeFrom(string $text): array
    {
        if (preg_match(self::PATTERN, $text, $found, PREG_UNMATCHED_AS_NULL) !== 1 || (float) $found[1] <= 0) {
            return [null, $text];
        }
        $unit = self::UNITS[array_find_key($found, fn (?string $part, int $index): bool => $index > 1 && $part !== null) ?? 2];

        return [new self((float) $found[1], $unit), (string) preg_replace(self::PATTERN, ' ', $text, 1)];
    }

    public function text(): string
    {
        return $this->size.' '.$this->unit->value;
    }

    /** 0.5 kg and 500 g are the same size. */
    public function fits(float $size, PackUnit $unit): bool
    {
        return $unit->amount($size) === $this->unit->amount($this->size);
    }
}
