<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Pricing\Domain\Models\PriceFile;
use Illuminate\Database\Eloquent\Builder;

/** Staff of all cities see every price file; others only their own, because a file can hold prices of any city. */
final class PriceFileAccess
{
    public function __construct(
        private readonly CurrentStaffScope $scope,
        private readonly CurrentStaffMember $staff,
    ) {}

    /** @return Builder<PriceFile> */
    public function visible(): Builder
    {
        return PriceFile::query()->when(! $this->scope->coversAllCities(), fn (Builder $query) => $query->where('created_by_id', $this->staff->id()));
    }

    /** By id or by the number staff see (PF-000031). */
    public function find(string $key): PriceFile
    {
        return $this->visible()->where(strlen($key) === 26 ? ['id' => strtolower($key)] : ['number' => (int) substr($key, 3)])->firstOrFail();
    }
}
