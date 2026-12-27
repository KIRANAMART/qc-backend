<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** Words we never show as a suggestion or as popular. Searching them works. */
final class BlockedWords
{
    /** @param  list<string>  $words */
    public function __construct(private readonly array $words) {}

    public function in(string $text): bool
    {
        return array_intersect(explode(' ', $text), $this->words) !== [];
    }
}
