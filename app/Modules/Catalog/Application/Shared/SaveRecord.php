<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shared;

use App\Modules\Catalog\Domain\Models\CatalogRecord;
use App\Modules\Identity\Contracts\CurrentStaffMember;

/** Writes a catalog master: raises the version and remembers who did it. */
final class SaveRecord
{
    public function __construct(private readonly CurrentStaffMember $staff) {}

    public function save(CatalogRecord $record): void
    {
        if ($record->exists) {
            $record->version++;
        }

        $this->stamp($record);
        $record->save();
    }

    public function delete(CatalogRecord $record): void
    {
        $this->stamp($record);
        $record->save();
        $record->delete();
    }

    private function stamp(CatalogRecord $record): void
    {
        $record->updated_by_id = $this->staff->id();
        $record->updated_by_name = $this->staff->name();
    }
}
