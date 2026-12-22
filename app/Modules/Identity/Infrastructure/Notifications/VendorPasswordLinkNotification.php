<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email copy of a vendor set-password (invite) or reset link; the SMS is the main channel. */
final class VendorPasswordLinkNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  'invite'|'owner_invite'|'reset'  $kind */
    public function __construct(public readonly string $kind, public readonly string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->kind === 'owner_invite') {
            $hours = (int) config('identity.vendor.invite_hours');

            return (new MailMessage)
                ->subject('You are approved to sell on KiranaMart')
                ->line('Your application is approved. Set a password to open the vendor portal, then add your shop location and products.')
                ->action('Set your password', $this->url)
                ->line("This link works once and expires in {$hours} hours. Later, use Forgot password on the sign-in page.");
        }

        if ($this->kind === 'invite') {
            $hours = (int) config('identity.vendor.invite_hours');

            return (new MailMessage)
                ->subject('You are added to the KiranaMart vendor portal')
                ->line('Your store owner added you to the KiranaMart vendor portal.')
                ->action('Set your password', $this->url)
                ->line("This link works once and expires in {$hours} hours.");
        }

        $minutes = (int) config('identity.vendor.password_reset_minutes');

        return (new MailMessage)
            ->subject('Reset your KiranaMart vendor portal password')
            ->line('We received a request to reset the password of your vendor portal account.')
            ->action('Reset password', $this->url)
            ->line("This link works once and expires in {$minutes} minutes.")
            ->line('If you did not ask for this, you can ignore this email; your password stays the same.');
    }
}
