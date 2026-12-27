<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Infrastructure\Jobs\DeleteImageFiles;

/** DELETE /admin/v1/catalog/media/{image}: only an unused one. Its files are removed for good. */
final class DeleteImage
{
    public function __construct(
        // Nobody can add the image to a product, category or brand while this lock is held.
        private readonly CatalogTransaction $transaction,
        private readonly FindImageUses $uses,
        private readonly SaveRecord $record,
        private readonly ImageAudit $audit,
    ) {}

    public function __invoke(Image $image): void
    {
        $this->transaction->run(function () use ($image): void {
            $image = Image::query()->lockForUpdate()->findOrFail($image->id);
            $uses = $this->uses->of($image->id);
            if ($uses !== []) {
                throw MediaException::inUse($image->file_name, array_map(fn (ImageUse $use): array => $use->toArray(), $uses));
            }

            $this->record->delete($image);
            $this->audit->record('image.deleted', $image, before: ImageAudit::snapshot($image));

            $sizes = $image->rendered_revision === null ? [] : ImageFiles::sizeKeys($image->id, $image->rendered_revision);
            DeleteImageFiles::dispatch([$image->original_key, ...$sizes])->afterCommit();
        });
    }
}
