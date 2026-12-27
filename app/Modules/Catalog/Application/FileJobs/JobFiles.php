<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Domain\Models\FileJob;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Files of imports and exports, on the disk catalog.media.disk. All private: every download needs a signed link.
 *
 *   catalog/files/{job}/incoming.csv   sent by the browser, not checked yet
 *   catalog/files/{job}/file.csv       the checked import, or the finished export
 *   catalog/files/{job}/problems.csv   lines that were left out, with the reason
 */
final class JobFiles
{
    public const INCOMING = 'incoming.csv';

    public const FILE = 'file.csv';

    public const PROBLEMS = 'problems.csv';

    public function uploadUrl(FileJob $job, Carbon $expiresAt): string
    {
        return $this->disk()->temporaryUploadUrl(self::key($job, self::INCOMING), $expiresAt)['url'];
    }

    public function downloadUrl(FileJob $job, string $file, string $name, Carbon $expiresAt): string
    {
        $name = str_replace(['/', '\\'], '-', $name);

        return $this->disk()->temporaryUrl(self::key($job, $file), $expiresAt, [
            'ResponseContentType' => 'text/csv; charset=utf-8',
            'ResponseContentDisposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $name, (string) preg_replace('/[^A-Za-z0-9._ -]/', '_', Str::ascii($name))),
            'ResponseCacheControl' => 'private, no-store',
        ]);
    }

    /** Null when it is not there. */
    public function size(FileJob $job, string $file): ?int
    {
        $key = self::key($job, $file);

        return $this->disk()->exists($key) ? $this->disk()->size($key) : null;
    }

    public function read(FileJob $job, string $file): string
    {
        return $this->disk()->get(self::key($job, $file)) ?? throw new \RuntimeException('A product file could not be read.');
    }

    /** @param  string|resource  $contents */
    public function save(FileJob $job, string $file, $contents): void
    {
        if ($this->disk()->put(self::key($job, $file), $contents, ['ContentType' => 'text/csv; charset=utf-8', 'CacheControl' => 'private, no-store']) === false) {
            throw new \RuntimeException('A product file could not be saved.');
        }
    }

    /** One request per file, see Partners\Application\Documents\DocumentFiles::deleteAllOf (Oracle, KAN-322). */
    public function delete(FileJob $job, string ...$files): void
    {
        foreach ($files === [] ? [self::INCOMING, self::FILE, self::PROBLEMS] : $files as $file) {
            if ($this->disk()->delete(self::key($job, $file)) === false) {
                throw new \RuntimeException('A product file could not be deleted.');
            }
        }
    }

    private static function key(FileJob $job, string $file): string
    {
        return "catalog/files/{$job->id}/{$file}";
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk((string) config('catalog.media.disk'));
    }
}
