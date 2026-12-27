<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Your price file is done". No prices inside: downloads need a login. */
final class PriceFileEnded extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, int>  $counts
     * @param  string|null  $problem  null = it is done
     */
    public function __construct(
        public readonly string $number,
        public readonly string $fileName,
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
        $mail = (new MailMessage)->subject("Your price file {$this->number} ".($this->problem === null ? 'is done' : 'did not finish'))->line("File: {$this->fileName}");
        if ($this->problem !== null) {
            $mail->line($this->problem);
        }
        $mail->line(number_format($this->counts['saved'] ?? 0).' prices saved.');
        if (($this->counts['left_out_lines'] ?? 0) > 0) {
            $mail->line(number_format($this->counts['left_out_lines']).' lines were left out. The error file says what to correct.');
        }

        return $mail->action('Open price files', (string) config('pricing.files.page_url'));
    }
}
