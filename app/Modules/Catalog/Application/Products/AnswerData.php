<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

final readonly class AnswerData
{
    /** @param  string|int|float|bool|null  $value  the id of a choice, a number, yes or no, or a text; null = no answer */
    public function __construct(
        public string $attributeId,
        public string|int|float|bool|null $value,
    ) {}
}
