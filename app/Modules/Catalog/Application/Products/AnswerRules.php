<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Models\Attribute;

/** Does each answer fit its attribute? Error fields end with the code of the attribute, e.g. attributes.storage. */
final class AnswerRules
{
    private const MAX_TEXT = 60;

    private const MAX_NUMBER = 999_999;

    /**
     * @param  list<AnswerData>  $answers
     * @param  list<Attribute>  $asked  the attributes the form asks here
     * @param  string  $field  where the answers sit in the form
     */
    public function check(array $answers, array $asked, string $field, ProductErrors $errors): void
    {
        $byId = array_column(array_map(fn (Attribute $attribute): array => [$attribute->id, $attribute], $asked), 1, 0);
        $seen = [];

        foreach ($answers as $index => $answer) {
            $attribute = $byId[$answer->attributeId] ?? null;
            if ($attribute === null) {
                $errors->add("{$field}.{$index}.attribute_id", 'This is not asked in the category. Reload the form and try again.');

                continue;
            }
            if (isset($seen[$attribute->id])) {
                $errors->add("{$field}.{$attribute->code}", "{$attribute->name} is answered twice.");
            }
            $seen[$attribute->id] = true;

            $problem = $answer->value === null ? null : $this->problem($attribute, $answer->value);
            if ($problem !== null) {
                $errors->add("{$field}.{$attribute->code}", $problem);
            }
        }
    }

    private function problem(Attribute $attribute, string|int|float|bool $value): ?string
    {
        return match ($attribute->type) {
            AttributeType::Choice => is_string($value) && $attribute->values->contains('id', $value) ? null : "Pick a value of {$attribute->name}.",
            AttributeType::Boolean => is_bool($value) ? null : 'Pick yes or no.',
            AttributeType::Text => is_string($value) && $value !== '' && mb_strlen($value) <= self::MAX_TEXT ? null : 'Enter up to '.self::MAX_TEXT.' letters.',
            AttributeType::Number => $this->numberProblem($attribute, $value),
            AttributeType::Measure => 'Enter it as the size and unit of a pack.',
        };
    }

    private function numberProblem(Attribute $attribute, string|int|float|bool $value): ?string
    {
        $min = $attribute->min_value ?? 0;
        $max = $attribute->max_value ?? self::MAX_NUMBER;

        if ($attribute->built_in) {
            return is_int($value) && $value >= $min && $value <= $max ? null : "Enter a whole number from {$min} to {$max}.";
        }

        $fits = (is_int($value) || is_float($value)) && $value >= $min && $value <= $max && round($value, 3) === (float) $value;

        return $fits ? null : "Enter a number from {$min} to {$max}, with up to 3 decimals.";
    }
}
