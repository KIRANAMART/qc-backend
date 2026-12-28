<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Models\StockFile;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * The CSV files themselves, all private: every download needs a signed link.
 *
 *   inventory/stock-files/{file}/incoming.csv   sent by the browser, not checked yet
 *   inventory/stock-files/{file}/file.csv       the file as it was checked
 *   inventory/stock-files/{file}/problems.csv   rows that were left out, with the reason
 */
final class StockFileStorage
{
    public const INCOMING = 'incoming.csv';

    public const FILE = 'file.csv';

    public const PROBLEMS = 'problems.csv';

    public function uploadLink(StockFile $file): FileLink
    {
        $expiresAt = now()->addMinutes((int) config('inventory.vendor_stock.files.link_minutes'));

        return new FileLink($this->disk()->temporaryUploadUrl(self::key($file, self::INCOMING), $expiresAt)['url'], $file->file_name, $expiresAt);
    }

    public function downloadLink(StockFile $file, string $which, string $name): FileLink
    {
        $expiresAt = now()->addMinutes((int) config('inventory.vendor_stock.files.link_minutes'));
        $name = str_replace(['/', '\\'], '-', $name);

        return new FileLink($this->disk()->temporaryUrl(self::key($file, $which), $expiresAt, [
            'ResponseContentType' => 'text/csv; charset=utf-8',
            'ResponseContentDisposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $name, (string) preg_replace('/[^A-Za-z0-9._ -]/', '_', Str::ascii($name))),
            'ResponseCacheControl' => 'private, no-store',
        ]), $name, $expiresAt);
    }

    /** Null when it is not there. */
    public function size(StockFile $file, string $which): ?int
    {
        $key = self::key($file, $which);

        return $this->disk()->exists($key) ? $this->disk()->size($key) : null;
    }

    public function read(StockFile $file, string $which): string
    {
        return $this->disk()->get(self::key($file, $which)) ?? throw new RuntimeException('A stock file could not be read.');
    }

    public function save(StockFile $file, string $which, string $contents): void
    {
        if ($this->disk()->put(self::key($file, $which), $contents, ['ContentType' => 'text/csv; charset=utf-8', 'CacheControl' => 'private, no-store']) === false) {
            throw new RuntimeException('A stock file could not be saved.');
        }
    }

    public function delete(StockFile $file, string ...$which): void
    {
        foreach ($which === [] ? [self::INCOMING, self::FILE, self::PROBLEMS] : $which as $one) {
            if ($this->disk()->delete(self::key($file, $one)) === false) {
                throw new RuntimeException('A stock file could not be deleted.');
            }
        }
    }

    private static function key(StockFile $file, string $which): string
    {
        return "inventory/stock-files/{$file->id}/{$which}";
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk((string) config('inventory.vendor_stock.files.disk'));
    }
}
