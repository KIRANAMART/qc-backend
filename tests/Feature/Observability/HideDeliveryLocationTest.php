<?php

declare(strict_types=1);

use App\Support\Observability\HideDeliveryLocation;
use Sentry\Event;

it('never sends the place of a customer to Sentry, in errors and in traces', function (): void {
    $event = Event::createEvent();
    $event->setRequest(['url' => 'https://api.example.test/customer/v1/catalog/home', 'headers' => ['x-delivery-location' => ['12.97,77.64'], 'Accept' => ['*/*']]]);

    expect(HideDeliveryLocation::from($event)->getRequest()['headers'])->toBe(['Accept' => ['*/*']])
        ->and(HideDeliveryLocation::from(Event::createEvent())->getRequest())->toBe([])
        ->and(config('sentry.before_send'))->toBe([HideDeliveryLocation::class, 'from'])
        ->and(config('sentry.before_send_transaction'))->toBe([HideDeliveryLocation::class, 'from']);
});
