<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Pricing\Contracts\Commission\FindsCommissionRates;
use App\Modules\Pricing\Infrastructure\Jobs\TellVendorAboutRate;
use App\Modules\Pricing\Infrastructure\Notifications\CommissionChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeSmsSender;

/*
 * KAN-442: the commission of vendors.
 */

require_once __DIR__.'/../../Support/fees.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

function commissionVendor(string $name, array $fields = [], ?string $email = ''): Vendor
{
    $vendor = Vendor::factory()->create(['shop_name' => $name, 'city_id' => priceCity()->id, ...$fields]);
    VendorUser::factory()->create(['vendor_id' => $vendor->id, 'role' => 'owner', 'email' => $email === '' ? "owner-{$vendor->number}@example.test" : $email]);

    return $vendor;
}

it('is for finance staff of all cities', function (): void {
    $vendor = commissionVendor('Sri Lakshmi Stores');
    $rate = COMMISSION."/vendor-rates/{$vendor->id}";
    $calls = [['GET', COMMISSION], ['GET', COMMISSION.'/history'], ['GET', COMMISSION.'/vendor-rates'], ['GET', $rate], ['PUT', COMMISSION.'/default'], ['PUT', $rate], ['POST', "{$rate}/remove"]];
    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    foreach ([storeStaff('city_head', 'city', [priceCity()->id]), storeStaff(['finance.commission.view', 'finance.commission.edit'], 'city', [priceCity()->id])] as $staff) {
        foreach ($calls as [$method, $url]) {
            $staff->json($method, $url)->assertForbidden();
        }
    }
    $viewer = storeStaff(['finance.commission.view']);
    foreach ($calls as $i => [$method, $url]) {
        expect($viewer->json($method, $url)->status())->toBe($i > 3 ? 403 : 200, "{$method} {$url}");
    }
    storeStaff('finance')->putJson($rate, ['percent' => 10, 'version' => 0])->assertOk();
});

it('starts at 12% for every vendor, and tells them when it changes', function (): void {
    [$one, $two, $three] = [commissionVendor('Sri Lakshmi Stores'), commissionVendor('Fresh Farm Direct', email: null), commissionVendor('Metro Fresh Foods')];
    $staff = storeStaff('finance', name: 'Asha Rao');
    $staff->getJson(COMMISSION)->assertOk()->assertJsonPath('data.percent', 12)->assertJsonPath('data.gst_percent', 18)->assertJsonPath('data.vendors', 3)->assertJsonPath('data.vendors_on_default', 3)->assertJsonPath('data.version', 1);
    $staff->putJson(COMMISSION."/vendor-rates/{$three->id}", ['percent' => 14.5, 'version' => 0])->assertOk();
    $this->sms->sent = [];
    Notification::fake();

    $this->travelTo('2026-12-28 04:45:00');
    $staff->putJson(COMMISSION.'/default', ['percent' => 10.25, 'version' => 1, 'note' => 'Secret plan'])->assertOk()
        ->assertJsonPath('data.percent', 10.25)->assertJsonPath('data.version', 2)->assertJsonPath('data.vendors_on_default', 2)->assertJsonPath('data.changed_by_name', 'Asha Rao');

    expect(app(FindsCommissionRates::class)->forVendors([$one->id, $two->id, $three->id]))->toBe([$one->id => 1025, $two->id => 1025, $three->id => 1450])
        ->and($this->sms->sent)->toHaveCount(2)
        ->and(json_encode($this->sms->sent, JSON_UNESCAPED_UNICODE))->toContain('from 12% to 10.25% for orders placed from 28 Dec 2026, 10:15. Older orders keep 12%.')->not->toContain('Secret plan');
    Notification::assertSentOnDemandTimes(CommissionChanged::class, 1);
    expect(lastAudit('commission.updated')->changes)->toEqual(['rate_bps' => ['from' => 1200, 'to' => 1025]]);

    // The same rate again tells nobody.
    $staff->putJson(COMMISSION.'/default', ['percent' => 10.25, 'version' => 2])->assertOk()->assertJsonPath('data.version', 2);
    $staff->putJson(COMMISSION.'/default', ['percent' => 11, 'version' => 1])->assertConflict()->assertJsonPath('code', 'SETTING_VERSION_CONFLICT');
    expect($this->sms->sent)->toHaveCount(2);
});

it('lets an own rate win until it is removed', function (): void {
    $vendor = commissionVendor('Sri Lakshmi Stores');
    $url = COMMISSION."/vendor-rates/{$vendor->id}";
    $staff = storeStaff('finance', name: 'Asha Rao');
    $staff->getJson($url)->assertOk()->assertJsonPath('data.own', false)->assertJsonPath('data.percent', 12)->assertJsonPath('data.version', 0)->assertJsonPath('data.changed_at', null);

    $staff->putJson($url, ['percent' => 8, 'version' => 0, 'note' => 'Agreed for 6 months'])->assertOk()
        ->assertJsonPath('data.own', true)->assertJsonPath('data.percent', 8)->assertJsonPath('data.default_percent', 12)->assertJsonPath('data.version', 1);
    $staff->putJson($url, ['percent' => 9, 'version' => 0])->assertConflict()->assertJsonPath('code', 'COMMISSION_RATE_EXISTS')->assertJsonPath('percent', 8);
    $staff->putJson($url, ['percent' => 9, 'version' => 5])->assertConflict()->assertJsonPath('code', 'SETTING_VERSION_CONFLICT');
    // 0% is allowed.
    $staff->putJson($url, ['percent' => 0, 'version' => 1])->assertOk()->assertJsonPath('data.version', 2);
    expect(app(FindsCommissionRates::class)->forVendors([$vendor->id]))->toBe([$vendor->id => 0]);

    $staff->postJson("{$url}/remove", ['version' => 1])->assertConflict();
    $staff->postJson("{$url}/remove", ['version' => 2])->assertOk()->assertJsonPath('data.own', false)->assertJsonPath('data.percent', 12);
    expect(app(FindsCommissionRates::class)->forVendors([$vendor->id]))->toBe([$vendor->id => 1200])
        ->and($this->sms->sent)->toHaveCount(3);

    $lines = $staff->getJson(COMMISSION."/history?vendor_id={$vendor->id}")->assertOk()->json('data');
    expect(array_map(fn (array $line): array => [$line['action'], $line['old_percent'], $line['new_percent'], $line['vendor_name'], $line['changed_by_name']], $lines))->toEqual([
        ['removed', 0, 12, 'Sri Lakshmi Stores', 'Asha Rao'], ['changed', 8, 0, 'Sri Lakshmi Stores', 'Asha Rao'], ['added', 12, 8, 'Sri Lakshmi Stores', 'Asha Rao'],
    ])->and($lines[2]['note'])->toBe('Agreed for 6 months');
    $staff->getJson(COMMISSION.'/history')->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('data.3.vendor_id', null)->assertJsonPath('data.3.old_percent', null);
    expect(lastAudit('commission.created')->changes['scope_id']['to'])->toBe($vendor->id);
});

it('keeps an own rate that is the same as the default, without a message', function (): void {
    $vendor = commissionVendor('Sri Lakshmi Stores');
    storeStaff('finance')->putJson(COMMISSION."/vendor-rates/{$vendor->id}", ['percent' => 12, 'version' => 0])->assertOk()->assertJsonPath('data.own', true);
    storeStaff('finance')->putJson(COMMISSION.'/default', ['percent' => 15, 'version' => 1])->assertOk();
    expect(app(FindsCommissionRates::class)->forVendors([$vendor->id]))->toBe([$vendor->id => 1200])->and($this->sms->sent)->toBe([]);
});

it('lists the vendors with their own rate', function (): void {
    $rates = [[commissionVendor('sri Lakshmi Stores'), 8], [commissionVendor('Fresh Farm Direct'), 10], [commissionVendor('Metro Fresh Foods', ['city_id' => delhi()->id]), 14.5]];
    commissionVendor('Daily Needs Corner');
    $staff = storeStaff('finance');
    foreach ($rates as [$vendor, $percent]) {
        $staff->putJson(COMMISSION."/vendor-rates/{$vendor->id}", ['percent' => $percent, 'version' => 0])->assertOk();
    }
    $names = fn (string $query): array => $staff->getJson(COMMISSION."/vendor-rates?{$query}")->assertOk()->json('data.*.vendor_name');
    expect($names(''))->toBe(['Fresh Farm Direct', 'Metro Fresh Foods', 'sri Lakshmi Stores'])
        ->and($names('search=FRESH'))->toBe(['Fresh Farm Direct', 'Metro Fresh Foods'])
        ->and($names('search='.$rates[0][0]->displayNumber()))->toBe(['sri Lakshmi Stores'])
        ->and($names('city_id='.delhi()->id))->toBe(['Metro Fresh Foods'])
        ->and($names('per_page=2&page=2'))->toBe(['sri Lakshmi Stores'])
        ->and($names('search=dragon'))->toBe([]);
    $staff->getJson(COMMISSION.'/vendor-rates?per_page=2')->assertJsonPath('meta.total', 3)->assertJsonPath('meta.last_page', 2);
});

it('checks the rate and the vendor', function (): void {
    $vendor = commissionVendor('Sri Lakshmi Stores');
    $staff = storeStaff('finance');
    foreach ([50.01, -1, 9.123, 'x', null] as $percent) {
        expect(storeErrors($staff->putJson(COMMISSION."/vendor-rates/{$vendor->id}", ['percent' => $percent, 'version' => 0])))->toBe(['percent' => 'Enter 0 to 50, up to 2 decimals.']);
    }
    $staff->putJson(COMMISSION.'/vendor-rates/01kd0000000000000000000000', ['percent' => 9, 'version' => 0])->assertNotFound();
    $staff->getJson(COMMISSION.'/vendor-rates/01kd0000000000000000000000')->assertNotFound();
});

it('sends the messages in the background, and the email also when the SMS fails', function (): void {
    $vendor = commissionVendor('Sri Lakshmi Stores', email: 'owner@example.test');
    Queue::fake();
    storeStaff('finance')->putJson(COMMISSION.'/default', ['percent' => 15, 'version' => 1])->assertOk();
    expect($this->sms->sent)->toBe([]);
    Queue::assertPushedOn('default', TellVendorAboutRate::class, fn (TellVendorAboutRate $job): bool => [$job->vendorId, $job->oldBps, $job->newBps] === [$vendor->id, 1200, 1500]);

    $this->app->bind(SmsSender::class, fn () => throw new RuntimeException('No SMS today'));
    $this->app->instance(SmsSender::class, new class implements SmsSender
    {
        public function send(string $phone, string $message): void
        {
            throw new RuntimeException('No SMS today');
        }
    });
    app()->call([new TellVendorAboutRate($vendor->id, 1200, 1500, now()->toIso8601String()), 'handle']);
    Notification::assertSentOnDemand(CommissionChanged::class, fn (CommissionChanged $mail, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'owner@example.test'
        && $mail->toMail($to)->subject === 'Your KiranaMart commission is now 15%');
});
