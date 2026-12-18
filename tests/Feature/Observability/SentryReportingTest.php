<?php

declare(strict_types=1);

use Sentry\Event;
use Sentry\SentrySdk;
use Sentry\State\HubInterface;

/**
 * Builds a Sentry hub with a fake DSN that keeps events in $captured instead of sending them.
 *
 * @param  list<Event>  $captured
 */
function fakeSentry(array &$captured): void
{
    config([
        'sentry.dsn' => 'https://public@sentry.example.test/1',
        'sentry.before_send' => function (Event $event) use (&$captured): ?Event {
            $captured[] = $event;

            return null; // never leave the test
        },
    ]);
    app()->forgetInstance(HubInterface::class);
    SentrySdk::setCurrentHub(app(HubInterface::class));
}

it('sends nothing while no DSN is set', function (): void {
    expect(config('sentry.dsn'))->toBeEmpty();
});

it('reports unhandled exceptions to Sentry', function (): void {
    $captured = [];
    fakeSentry($captured);

    report(new RuntimeException('KAN-40 test error'));

    expect($captured)->toHaveCount(1)
        ->and($captured[0]->getExceptions()[0]->getValue())->toBe('KAN-40 test error');
});

it('does not send personal data by default', function (): void {
    expect(config('sentry.send_default_pii'))->toBeFalse();
});
