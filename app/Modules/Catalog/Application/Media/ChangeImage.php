<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Infrastructure\Jobs\ResizeImage;
use Closure;
use Illuminate\Support\Facades\DB;

/** What every change of a library image has in common: one at a time, version check, audit entry. */
final class ChangeImage
{
    public function __construct(
        private readonly SaveRecord $record,
        private readonly ImageAudit $audit,
    ) {}

    /**
     * @param  int|null  $version  the version the editor loaded; null = change it whatever it is
     * @param  Closure(Image): void  $change  sets the new values, does not save
     */
    public function run(Image $image, ?int $version, string $action, Closure $change): Image
    {
        return DB::transaction(function () use ($image, $version, $action, $change): Image {
            $image = Image::query()->lockForUpdate()->findOrFail($image->id);
            if ($version !== null && $image->version !== $version) {
                throw CatalogException::changedByOthers('image', $image);
            }

            $before = ImageAudit::snapshot($image);
            $change($image);
            $after = ImageAudit::snapshot($image);

            if ($after !== $before) {
                $this->record->save($image);
                $this->audit->record($action, $image, $before, $after);
            }

            return $image;
        });
    }

    /** New shop sizes under a new address. The old ones stay in use until these are ready. */
    public function renderAgain(Image $image): void
    {
        $image->revision++;
        $image->status = ImageStatus::Processing;
        ResizeImage::dispatch($image->id, $image->revision)->afterCommit();
    }
}
