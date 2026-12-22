<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Documents;

use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * KYC files in the private bucket (config partners.documents.disk). Nothing here is public: every read and
 * upload from outside needs a signed link that ends after a few minutes.
 *
 *   vendor-applications/{application}/incoming/{upload}   sent by the browser, not checked yet
 *   vendor-applications/{application}/{random}.pdf         checked by us
 */
final class DocumentFiles
{
    private const ROOT = 'vendor-applications';

    public static function incomingKey(string $applicationId, string $uploadId): string
    {
        return self::ROOT."/{$applicationId}/incoming/{$uploadId}";
    }

    public static function checkedKey(string $applicationId, string $extension): string
    {
        return self::ROOT."/{$applicationId}/".strtolower((string) Str::ulid()).".{$extension}";
    }

    public function uploadUrl(string $key, Carbon $expiresAt): string
    {
        return $this->disk()->temporaryUploadUrl($key, $expiresAt)['url'];
    }

    /** Opens in the browser, with our own content type, whatever the vendor claimed. */
    public function viewUrl(VendorApplicationDocument $document, Carbon $expiresAt): string
    {
        $name = str_replace(['/', '\\'], '-', $document->file_name);
        $fallback = (string) preg_replace('/[^A-Za-z0-9._ -]/', '_', Str::ascii($name));

        return $this->disk()->temporaryUrl($document->storage_key, $expiresAt, [
            'ResponseContentType' => $document->mime_type,
            'ResponseContentDisposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, $name, $fallback),
            'ResponseCacheControl' => 'private, no-store',
        ]);
    }

    /** Null when nothing was uploaded. */
    public function size(string $key): ?int
    {
        return $this->disk()->exists($key) ? $this->disk()->size($key) : null;
    }

    public function read(string $key): string
    {
        return $this->disk()->get($key) ?? throw new \RuntimeException('A KYC file could not be read.');
    }

    public function save(string $key, string $contents, string $mimeType): void
    {
        if ($this->disk()->put($key, $contents, ['ContentType' => $mimeType]) === false) {
            throw new \RuntimeException('A KYC file could not be saved.');
        }
    }

    public function delete(string $key): void
    {
        if ($this->disk()->delete($key) === false) {
            throw new \RuntimeException('A KYC file could not be deleted.');
        }
    }

    /**
     * One request per file. deleteDirectory() sends S3 "DeleteObjects" with a CRC32 checksum, and Oracle's S3 API
     * documents only CRC32C, SHA-256 or MD5 for that request (KAN-322).
     */
    public function deleteAllOf(string $applicationId): void
    {
        foreach ($this->disk()->allFiles(self::ROOT."/{$applicationId}") as $key) {
            $this->delete($key);
        }
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk((string) config('partners.documents.disk'));
    }
}
