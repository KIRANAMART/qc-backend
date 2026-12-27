<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Models\ImageUpload;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** Only the staff member who started an upload can finish it; for others it does not exist (404). */
final class FindUpload
{
    public function __construct(private readonly CurrentStaffMember $staff) {}

    /** @throws ModelNotFoundException<ImageUpload> */
    public function __invoke(string $id, bool $lock = false): ImageUpload
    {
        return ImageUpload::query()
            ->where('staff_id', $this->staff->id())
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail(strtolower($id));
    }
}
