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
        [$kind, $factor] = match ($this) {
            self::Gram => ['weight', 1],
            self::Kilogram => ['weight', 1000],
            self::Millilitre => ['volume', 1],
            self::Litre => ['volume', 1000],
            self::Piece => ['piece', 1],
            self::Pack => ['pack', 1],
        };

        return $kind.' '.number_format($size * $factor, 3, '.', '');
    }
}
