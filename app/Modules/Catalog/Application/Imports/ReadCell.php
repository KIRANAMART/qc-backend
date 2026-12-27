<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\AttributeValue;

/** Text of a cell to the value the product form sends. What the form checks itself is not checked here. */
final class ReadCell
{
    /**
     * @param  class-string<\BackedEnum>  $enum
     */
    public static function word(string $cell, string $enum): string
    {
        $words = array_map(fn (\BackedEnum $case): string => (string) $case->value, $enum::cases());
        $word = mb_strtolower($cell);

        return in_array($word, $words, true) ? $word : throw new CellProblem('Write one of these: '.implode(', ', $words).'.');
    }

    /** "₹1,299.50" => 129950 */
    public static function price(string $cell): int
    {
        $number = str_replace(['₹', ',', ' ', "\u{A0}"], '', $cell);
        if (preg_match('/\A(\d{1,6})(?:\.(\d{1,2})0*)?\z/', $number, $match) !== 1) {
            throw new CellProblem('Write the price in rupees, like 28 or 28.50.');
        }

        return (int) $match[1] * 100 + (int) str_pad($match[2] ?? '', 2, '0');
    }

    public static function size(string $cell): float
    {
        return is_numeric($cell) ? (float) $cell : throw new CellProblem('Write only the number here, and the unit in its own column.');
    }

    public static function barcode(string $cell): string
    {
        if (preg_match('/\A[\d.,]+e\+?\d+\z/i', $cell) === 1) {
            throw new CellProblem('Excel shortened this number. Format the column as Text and enter the barcode again.');
        }

        return $cell;
    }

    public static function answer(Attribute $attribute, string $cell): string|int|float|bool
    {
        return match ($attribute->type) {
            AttributeType::Choice => $attribute->values->first(fn (AttributeValue $value): bool => mb_strtolower($value->label) === mb_strtolower($cell)
                || ($value->code !== null && mb_strtolower($value->code) === mb_strtolower($cell)))->id
                ?? throw new CellProblem($attribute->values->count() > 10
                    ? "{$attribute->name} has no value like this."
                    : 'Write one of these: '.$attribute->values->pluck('label')->implode(', ').'.'),
            AttributeType::Number, AttributeType::Measure => match (true) {
                preg_match('/\A-?\d{1,9}\z/', $cell) === 1 => (int) $cell,
                is_numeric($cell) => floor((float) $cell) === (float) $cell ? (int) $cell : (float) $cell,
                default => throw new CellProblem('Write only the number.'),
            },
            AttributeType::Boolean => match (mb_strtolower($cell)) {
                'yes', 'true', '1' => true,
                'no', 'false', '0' => false,
                default => throw new CellProblem('Write yes or no.'),
            },
            AttributeType::Text => $cell,
        };
    }
}
