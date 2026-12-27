<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

/** An uploaded file that passed the checks. */
final readonly class CheckedFile
{
    public function __construct(
        public string $fileName,
        public string $contents,
        public Picture $picture,
        public string $checksum,
    ) {}

    /** @return array<string, mixed> the columns of catalog.images that describe the file */
    public function columns(string $originalKey): array
    {
        return [
            'file_name' => $this->fileName,
            'original_key' => $originalKey,
            'original_cleaned' => false,
            'mime_type' => $this->picture->mimeType,
            'width' => $this->picture->width,
            'height' => $this->picture->height,
            'size_bytes' => strlen($this->contents),
            'checksum' => $this->checksum,
            'crop' => null,
        ];
    }
}
