<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Audit;

use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Audit retention (KAN-173, IAM-W4 default 1 year online): entries older than identity.audit.retention_days
 * are written to the archive disk as gzip JSON lines (one file per batch), checked, and only then removed
 * from identity.audit_entries. This is the only code that removes audit rows; the model itself refuses
 * update and delete. The run itself is audited as audit.archived (System).
 */
final class ArchiveOldAuditEntries
{
    public const MIN_RETENTION_DAYS = 90;

    public function __construct(
        private readonly Filesystems $filesystems,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * @return array{cutoff: string, archived: int, files: list<string>}
     */
    public function __invoke(bool $dryRun = false): array
    {
        $days = (int) config('identity.audit.retention_days');
        if ($days < self::MIN_RETENTION_DAYS) {
            throw new InvalidArgumentException('AUDIT_RETENTION_DAYS must be at least '.self::MIN_RETENTION_DAYS.", got {$days}.");
        }

        $cutoff = Carbon::now()->subDays($days);
        $old = DB::table('identity.audit_entries')->where('created_at', '<', $cutoff);

        if ($dryRun) {
            return ['cutoff' => $cutoff->toIso8601String(), 'archived' => (clone $old)->count(), 'files' => []];
        }

        $disk = $this->filesystems->disk((string) config('identity.audit.archive_disk'));
        $base = trim((string) config('identity.audit.archive_path'), '/');
        $batch = max(1, (int) config('identity.audit.archive_batch'));
        $run = Str::lower((string) Str::ulid());
        $files = [];
        $archived = 0;

        while (true) {
            $rows = (clone $old)->orderBy('created_at')->orderBy('id')->limit($batch)->get();
            if ($rows->isEmpty()) {
                break;
            }

            $first = Carbon::parse((string) $rows->first()->created_at);
            $path = sprintf('%s/%s/audit-%s-%s-%03d.jsonl.gz', $base, $first->format('Y/m'), $first->format('Ymd'), $run, count($files) + 1);
            $lines = $rows->map(fn (object $row): string => (string) json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))->implode("\n")."\n";
            $gzip = gzencode($lines, 9);

            if ($gzip === false || ! $disk->put($path, $gzip) || $disk->size($path) !== strlen($gzip)) {
                throw new RuntimeException("Could not write audit archive {$path}; nothing was removed from this batch.");
            }

            DB::table('identity.audit_entries')->whereIn('id', $rows->pluck('id')->all())->delete();
            $files[] = $path;
            $archived += $rows->count();
        }

        if ($archived > 0) {
            $this->audit->record('identity', 'audit.archived', 'audit_archive', $run, after: [
                'entries' => $archived,
                'older_than' => $cutoff->toIso8601String(),
                'disk' => (string) config('identity.audit.archive_disk'),
                'files' => $files,
            ]);
        }

        return ['cutoff' => $cutoff->toIso8601String(), 'archived' => $archived, 'files' => $files];
    }
}
