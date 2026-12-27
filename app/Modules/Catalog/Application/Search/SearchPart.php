<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** One typed word, or a few that belong together because the word list has them ("shimla mirch"). */
final readonly class SearchPart
{
    /** @param  list<SearchMeaning>  $meanings  other words for it; any of them fits too */
    public function __construct(
        public string $typed,
        public array $meanings = [],
    ) {}
}
