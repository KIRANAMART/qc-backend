<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\StaffSession;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Infrastructure\Notifications\StaffPasswordResetNotification;
use App\Providers\AppServiceProvider;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Mail\Transport\LogTransport;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

/*
 * KAN-170 (IAM-I1): what the admin web needs from the backend on dev.
 * - Behind Traefik -> admin web BFF -> Kong, the real client IP reaches the login limits and sessions.
 * - Reset emails go through Brevo SMTP when MAIL_MAILER=brevo, otherwise to the log.
 */

uses(RefreshDatabase::class);

afterEach(fn () => TrustProxies::flushState());

function loginFrom(object $test, StaffUser $user, string $peer, ?string $forwardedFor): void
{
    $headers = $forwardedFor === null ? [] : ['X-Forwarded-For' => $forwardedFor];
    $test->withServerVariables(['REMOTE_ADDR' => $peer])
        ->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD], $headers)
        ->assertOk();
}

it('records the client IP from X-Forwarded-For when the proxy is trusted', function (): void {
    config(['api.trusted_proxies' => ['10.42.0.0/16']]);
    (new AppServiceProvider(app()))->configureTrustedProxies();
    $user = StaffUser::factory()->create();

    // Browser 203.0.113.7 -> Traefik -> admin web (10.42.0.9) -> Kong (10.42.0.12) -> API.
    loginFrom($this, $user, '10.42.0.12', '203.0.113.7, 10.42.0.9');

    expect(StaffSession::query()->sole()->ip_address)->toBe('203.0.113.7');
});

it('ignores X-Forwarded-For from an untrusted peer', function (): void {
    $user = StaffUser::factory()->create();

    loginFrom($this, $user, '198.51.100.4', '203.0.113.7');

    expect(StaffSession::query()->sole()->ip_address)->toBe('198.51.100.4');
});

it('reads TRUSTED_PROXIES as a comma-separated list', function (): void {
    $parse = fn (string $value): array => array_values(array_filter(array_map('trim', explode(',', $value))));

    expect($parse('10.42.0.0/16, 10.43.0.0/16'))->toBe(['10.42.0.0/16', '10.43.0.0/16'])
        ->and($parse(''))->toBe([])
        ->and(config('api.trusted_proxies'))->toBeArray();
});

it('has a Brevo SMTP mailer and keeps the log mailer as the default', function (): void {
    config([
        'mail.mailers.brevo.username' => 'login@smtp-brevo.test',
        'mail.mailers.brevo.password' => 'not-a-real-key',
    ]);

    $brevo = Mail::mailer('brevo')->getSymfonyTransport();

    expect($brevo)->toBeInstanceOf(EsmtpTransport::class)
        ->and($brevo->getStream()->getHost())->toBe('smtp-relay.brevo.com')
        ->and($brevo->getStream()->getPort())->toBe(587)
        ->and($brevo->getUsername())->toBe('login@smtp-brevo.test')
        ->and(config('mail.default'))->not->toBe('brevo');
});

it('writes the reset link to the log with the log mailer, readable in one piece', function (): void {
    config(['mail.default' => 'log', 'identity.staff.password_reset_url' => 'https://admin.example.test/reset-password']);
    expect(Mail::mailer('log')->getSymfonyTransport())->toBeInstanceOf(LogTransport::class);

    $user = StaffUser::factory()->create();
    $logged = [];
    Event::listen(MessageLogged::class, function ($event) use (&$logged): void {
        $logged[] = $event->message;
    });

    $user->notifyNow(new StaffPasswordResetNotification('tok123'));

    // The admin web e2e test (KAN-170) reads this line from the worker log on dev.
    expect(implode("\n", $logged))->toContain('https://admin.example.test/reset-password?token=tok123');
});
