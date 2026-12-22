<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorApplication;
use Illuminate\Database\Eloquent\Builder;

/** Does another vendor use the GSTIN or PAN of this application? Compared by hash, the numbers are encrypted. */
final class TaxIdUse
{
    public function byAnotherVendor(VendorApplication $application): bool
    {
        $hashes = array_filter(['gstin_hash' => $application->gstin_hash, 'pan_hash' => $application->pan_hash]);
        if ($hashes === []) {
            return false;
        }

        return Vendor::query()
            ->where('application_id', '!=', $application->id)
            ->where(function (Builder $query) use ($hashes): void {
                foreach ($hashes as $column => $hash) {
                    $query->orWhere($column, $hash);
                }
            })
            ->exists();
    }
}
