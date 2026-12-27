<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** What a word of the list stands for: aloo means potato, except sweet potato. */
final readonly class SearchMeaning
{
    public function __construct(
        /** The word of the list, "aloo". While typing it can be longer than what was typed. */
        public string $word,
        public string $means,
        public ?string $except,
    ) {}
}
