<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

/** What happened to each of the listings of one call. */
final readonly class ChangedListings
{
    /**
     * @param  list<string>  $done  also those that were like that already
     * @param  array<string, ListingException>  $failed  listing id => why
     */
    public function __construct(
        public array $done,
        public array $failed,
    ) {}

    /** For a call about one listing. */
    public function throwIfFailed(): void
    {
        foreach ($this->failed as $problem) {
            throw $problem;
        }
    }
}
