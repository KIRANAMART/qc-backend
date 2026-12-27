<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** The kind of answer. Measure (number + one of the units in "values") is for built in attributes only. */
enum AttributeType: string
{
    case Choice = 'choice';
    case Number = 'number';
    case Boolean = 'boolean';
    case Text = 'text';
    case Measure = 'measure';

    /** @return list<self> what staff can pick for their own attributes */
    public static function forOwn(): array
    {
        return [self::Choice, self::Number, self::Boolean, self::Text];
    }
}
