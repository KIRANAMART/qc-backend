<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Invite email for a new staff user: link to the admin web to set the first password (48 h, single use). */
final class StaffInviteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function inviteUrl(): string
    {
        return config('identity.staff.invite_url').'?'.http_build_query(['token' => $this->token]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $hours = (int) config('identity.staff.invite_hours');

        return (new MailMessage)
            ->subject('You are invited to the KiranaMart admin')
            ->line('An administrator created a KiranaMart admin account for you.')
            ->action('Set your password', $this->inviteUrl())
            ->line("This link works once and expires in {$hours} hours. Ask your administrator for a new invite if it expires.");
    }
}
