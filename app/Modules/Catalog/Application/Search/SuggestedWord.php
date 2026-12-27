<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

final readonly class SuggestedWord
{
    public function __construct(
        /** What to search when it is picked: "potato". */
        public string $text,
        /** The word of the list that led to it: "aloo". The screen shows "potato (aloo)". */
        public ?string $meaningOf = null,
    ) {}
}
