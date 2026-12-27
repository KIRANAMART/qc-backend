<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Units of a pack size. The same codes as the values of the built in attribute "pack_size". */
enum PackUnit: string
{
    case Gram = 'g';
    case Kilogram = 'kg';
    case Millilitre = 'ml';
    case Litre = 'l';
    case Piece = 'piece';
    case Pack = 'pack';

    /** The same text for the same amount: 0.5 l and 500 ml both give "volume 500.000". */
    public function amount(float $size): string
    {
        [$kind, $amount] = $this->measure($size);

        return $kind.' '.number_format($amount, 3, '.', '');
    }

    /** @return array{'weight'|'volume'|'piece'|'pack', float} in grams, millilitres or pieces */
    public function measure(float $size): array
    {
        return match ($this) {
            self::Gram => ['weight', $size],
            self::Kilogram => ['weight', $size * 1000],
            self::Millilitre => ['volume', $size],
            self::Litre => ['volume', $size * 1000],
            self::Piece => ['piece', $size],
            self::Pack => ['pack', $size],
        };
    }
}
