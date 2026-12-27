<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Stores;

/** What other modules may know about a dark store of ours. */
final readonly class DarkStoreSummary
{
    /**
     * @param  string  $code  BLR-07
     * @param  string  $cityCode  BLR
     * @param  'company'|'franchise'  $type
     */
    public function __construct(
        public string $id,
        public string $code,
        public string $name,
        public string $cityId,
        public string $cityCode,
        public string $cityName,
        public string $type,
    ) {}

    /** "Indiranagar, BLR-01" */
    public function label(): string
    {
        return "{$this->name}, {$this->code}";
    }
}
