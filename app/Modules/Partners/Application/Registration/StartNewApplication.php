<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use Illuminate\Support\Facades\DB;

/**
 * POST /vendor/v1/partners/application/start-new: after a reject. The typed details are copied, the files
 * must be uploaded again.
 */
final class StartNewApplication
{
    public function __invoke(VendorApplication $rejected): VendorApplication
    {
        return DB::transaction(function () use ($rejected): VendorApplication {
            // A double click waits here and then finds the application of the first click.
            $old = VendorApplication::query()->lockForUpdate()->findOrFail($rejected->id);
            $newer = VendorApplication::query()->where('owner_phone', $old->owner_phone)->where('id', '>', $old->id)->exists();
            if ($old->status !== VendorApplicationStatus::Rejected || $newer) {
                throw RegistrationException::notRejected();
            }

            $new = new VendorApplication($old->only($old->getFillable()));
            $new->previous_application_id = $old->id;
            $new->save();

            return $new;
        });
    }
}
