<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Modules\Notifications\Contracts\SmsSender;

/** Keeps sent SMS in memory so tests can read the OTP. */
final class FakeSmsSender implements SmsSender
{
    /** @var list<array{phone: string, message: string}> */
    public array $sent = [];

    public function send(string $phone, string $message): void
    {
        $this->sent[] = ['phone' => $phone, 'message' => $message];
    }

    /** The 6-digit code of the last SMS to this number. */
    public function lastCode(string $phone): string
    {
        foreach (array_reverse($this->sent) as $sms) {
            if ($sms['phone'] === $phone && preg_match('/\b(\d{6})\b/', $sms['message'], $match) === 1) {
                return $match[1];
            }
        }

        throw new \RuntimeException("No OTP sent to {$phone}.");
    }
}
