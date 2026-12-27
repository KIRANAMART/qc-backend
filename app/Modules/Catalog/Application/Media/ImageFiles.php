<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImageSize;
use App\Modules\Catalog\Domain\Models\Image;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Picture files on the disk catalog.media.disk.
 *
 *   catalog/incoming/{upload}                    sent by the browser, not checked yet
 *   catalog/originals/{image}/{random}           private
 *   catalog/requests/{request}/{photo}           photos vendors sent with a product request, private
 *   catalog/images/{image}/{revision}/card.webp  the only folder customers get, never changed after it is written
 */
final class ImageFiles
{
    public const PUBLIC_FOLDER = 'catalog/images';

    public static function incomingKey(string $uploadId): string
    {
        return "catalog/incoming/{$uploadId}";
    }

    public static function originalKey(string $imageId): string
    {
        return "catalog/originals/{$imageId}/".strtolower((string) Str::ulid());
    }

    public static function requestPhotoKey(string $requestId, string $photoId): string
    {
        return "catalog/requests/{$requestId}/{$photoId}";
    }

    public static function sizeKey(string $imageId, int $revision, ImageSize $size): string
    {
        return self::PUBLIC_FOLDER."/{$imageId}/{$revision}/{$size->value}.webp";
    }

    /** @return list<string> */
    public static function sizeKeys(string $imageId, int $revision): array
    {
        return array_map(fn (ImageSize $size): string => self::sizeKey($imageId, $revision, $size), ImageSize::cases());
    }

    public function uploadUrl(string $key, Carbon $expiresAt): string
    {
        return $this->disk()->temporaryUploadUrl($key, $expiresAt)['url'];
    }

    /** For the crop tool; ends after a few minutes. */
    public function originalUrl(Image $image): string
    {
        return $this->privateUrl($image->original_key);
    }

    /** A link to a private picture that ends after a few minutes. */
    public function privateUrl(string $key): string
    {
        return $this->disk()->temporaryUrl($key, now()->addMinutes((int) config('catalog.media.link_minutes')));
    }

    /**
     * Addresses of the shop sizes. With catalog.media.public_url (the CDN, KAN-381) they never change; without it
     * they are signed links that end.
     *
     * @return array{thumb: string, card: string, full: string}|null null while there are none
     */
    public function urls(string $imageId, ?int $revision): ?array
    {
        if ($revision === null) {
            return null;
        }

        return [
            'thumb' => $this->url(self::sizeKey($imageId, $revision, ImageSize::Thumb)),
            'card' => $this->url(self::sizeKey($imageId, $revision, ImageSize::Card)),
            'full' => $this->url(self::sizeKey($imageId, $revision, ImageSize::Full)),
        ];
    }

    /** Null when nothing was uploaded. */
    public function size(string $key): ?int
    {
        return $this->disk()->exists($key) ? $this->disk()->size($key) : null;
    }

    public function read(string $key): string
    {
        return $this->disk()->get($key) ?? throw new \RuntimeException('A picture could not be read.');
    }

    public function savePrivate(string $key, string $contents, string $mimeType): void
    {
        $this->save($key, $contents, ['ContentType' => $mimeType, 'CacheControl' => 'private, no-store']);
    }

    /** Browsers and the CDN may keep it forever: another picture gets another address. */
    public function saveSize(string $key, string $contents): void
    {
        $this->save($key, $contents, ['ContentType' => 'image/webp', 'CacheControl' => 'public, max-age=31536000, immutable']);
    }

    /** One request per file, see Partners\Application\Documents\DocumentFiles::deleteAllOf (Oracle, KAN-322). */
    public function delete(string ...$keys): void
    {
        foreach ($keys as $key) {
            if ($this->disk()->delete($key) === false) {
                throw new \RuntimeException('A picture could not be deleted.');
            }
        }
    }

    private function url(string $key): string
    {
        $public = (string) config('catalog.media.public_url');

        return $public === ''
            ? $this->disk()->temporaryUrl($key, now()->addMinutes((int) config('catalog.media.view_link_minutes')))
            : rtrim($public, '/').'/'.$key;
    }

    /** @param  array<string, string>  $options */
    private function save(string $key, string $contents, array $options): void
    {
        if ($this->disk()->put($key, $contents, $options) === false) {
            throw new \RuntimeException('A picture could not be saved.');
        }
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk((string) config('catalog.media.disk'));
    }
}
