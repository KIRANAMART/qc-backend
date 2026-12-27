<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** What a customer searches, in the form the search needs. All parts must fit. */
final readonly class SearchTerms
{
    /** @param  list<SearchPart>  $parts  empty when only a size was typed */
    public function __construct(
        public array $parts,
        public ?SearchSize $size = null,
        /** The customer is still typing the last word. */
        public bool $unfinished = false,
    ) {}

    /** The words without the size. */
    public function words(): string
    {
        return implode(' ', array_map(fn (SearchPart $part): string => $part->typed, $this->parts));
    }

    /** Words and size as one text: "atta 10 kg". */
    public function text(): string
    {
        return trim($this->words().' '.$this->size?->text());
    }
}
