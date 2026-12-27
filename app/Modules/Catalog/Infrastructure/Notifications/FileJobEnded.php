<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Notifications;

use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Your import is done". No file inside: downloads need a login. */
final class FileJobEnded extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array<string, int>  $counts */
    public function __construct(
        public readonly string $number,
        public readonly string $fileName,
        public readonly FileJobKind $kind,
        public readonly FileJobStatus $status,
        public readonly array $counts,
        public readonly ?string $problem,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $what = $this->kind === FileJobKind::Import ? 'import' : 'export';
        $mail = (new MailMessage)->subject("Your {$what} {$this->number} ".($this->status === FileJobStatus::Done ? 'is done' : 'did not finish'))->line("File: {$this->fileName}");

        if ($this->status !== FileJobStatus::Done) {
            $mail->line((string) $this->problem);
        } elseif ($this->kind === FileJobKind::Import) {
            $mail->line("{$this->count('new')} new products ({$this->count('drafts')} as drafts), {$this->count('changed')} changed, {$this->count('unchanged')} unchanged.");
            if ($this->count('left_out') > 0) {
                $mail->line("{$this->count('left_out_rows')} lines were left out. The error file says what to correct.");
            }
        } else {
            $mail->line('You can download it for '.config('catalog.files.keep_file_days').' days.');
        }

        return $mail->action('Open Import and export', (string) config('catalog.files.page_url'));
    }

    private function count(string $name): string
    {
        return number_format($this->counts[$name] ?? 0);
    }
}
