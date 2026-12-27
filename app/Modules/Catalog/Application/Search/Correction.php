<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** What a customer probably meant. */
final readonly class Correction
{
    /**
     * @param  string|null  $sure  the whole search with every wrong word fixed, when there is no doubt
     * @param  list<string>  $near  other searches that may be meant, best first; $sure is the first of them
     */
    public function __construct(
        public ?string $sure,
        public array $near,
    ) {}
}
