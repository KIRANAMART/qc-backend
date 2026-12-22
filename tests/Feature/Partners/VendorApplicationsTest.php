<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Application\Applications\SubmitApplication;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\DocumentMark;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Infrastructure\Notifications\VendorApplicationMail;
use App\Modules\Stores\Domain\Enums\IndianState;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Fakes\FakeSmsSender;

require_once __DIR__.'/../../Support/partners.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

// ---------- list

it('lists submitted applications oldest first, without drafts', function (): void {
    $city = City::factory()->create(['name' => 'Bengaluru']);
    VendorApplication::factory()->create(['shop_name' => 'Draft Shop']);
    $new = VendorApplication::factory()->submitted()->create(['city_id' => $city->id, 'shop_name' => 'New Shop']);
    $old = VendorApplication::factory()->submitted(DocumentMark::Ok)->create(['shop_name' => 'Old Shop', 'delivery_mode' => DeliveryMode::DarkStoreStock]);
    $old->forceFill(['submitted_at' => now()->subDays(4)])->save();

    storeStaff('admin')->getJson('/admin/v1/partners/applications?status=submitted')->assertOk()
        ->assertJsonPath('data.*.shop_name', ['Old Shop', 'New Shop'])
        ->assertJsonPath('data.0.documents', ['ok' => 5, 'required' => 5])
        ->assertJsonPath('data.0.delivery_mode', 'dark_store_stock')
        ->assertJsonPath('data.1.documents', ['ok' => 0, 'required' => 5])
        ->assertJsonPath('data.1.city', ['id' => $city->id, 'name' => 'Bengaluru'])
        ->assertJsonPath('data.1.number', $new->displayNumber())
        ->assertJsonPath('data.1.submit_count', 1)
        ->assertJsonPath('meta.status_counts', ['submitted' => 2, 'changes_requested' => 0, 'approved' => 0, 'rejected' => 0, 'all' => 2]);

    // Without a status the newest comes first.
    storeStaff('admin')->getJson('/admin/v1/partners/applications')->assertOk()
        ->assertJsonPath('data.*.shop_name', ['New Shop', 'Old Shop']);
});

it('searches and filters, and keeps the tab numbers', function (): void {
    $a = VendorApplication::factory()->submitted()->create(['shop_name' => 'Sri Lakshmi', 'legal_name' => 'SL Traders', 'delivery_mode' => DeliveryMode::CompanyDelivery]);
    $b = VendorApplication::factory()->submitted()->create(['shop_name' => 'Gupta Dairy', 'legal_name' => 'Gupta and Sons', 'delivery_mode' => DeliveryMode::OwnDelivery]);
    $ids = fn (string $query): array => storeStaff('admin')->getJson('/admin/v1/partners/applications?'.$query)->assertOk()
        ->assertJsonPath('meta.status_counts.all', 2)->json('data.*.id');

    expect($ids('search=lakshmi'))->toBe([$a->id])
        ->and($ids('search=and sons'))->toBe([$b->id])
        ->and($ids('search='.$a->displayNumber()))->toBe([$a->id])
        ->and($ids('search='.substr($b->owner_phone, 3)))->toBe([$b->id])
        // Part of a mobile finds nobody.
        ->and($ids('search='.substr($b->owner_phone, 3, 9)))->toBe([])
        ->and($ids('search=%25'))->toBe([])
        ->and($ids('delivery_mode=company_delivery'))->toBe([$a->id])
        ->and($ids('city_id='.strtoupper((string) $b->city_id)))->toBe([$b->id])
        ->and($ids('status=approved'))->toBe([]);

    storeStaff('admin')->getJson('/admin/v1/partners/applications?status=draft')->assertStatus(400);
});

// ---------- access

it('shows a city head only their city, with private details masked', function (): void {
    $city = City::factory()->create();
    $own = VendorApplication::factory()->submitted()->create([
        'city_id' => $city->id, 'owner_phone' => '+919800000101', 'owner_email' => 'lr@example.com', 'gstin' => '29ABCDE1234F1Z5', 'pan' => 'ABCDE1234F',
    ]);
    $other = VendorApplication::factory()->submitted()->create();
    $head = storeStaff('city_head', 'city', [$city->id]);

    $head->getJson('/admin/v1/partners/applications')->assertOk()
        ->assertJsonPath('data.*.id', [$own->id])->assertJsonPath('meta.status_counts.all', 1);
    $head->getJson(applicationPath($other))->assertNotFound();

    $response = $head->getJson(applicationPath($own))->assertOk()
        ->assertJsonPath('data.private_masked', true)
        ->assertJsonPath('data.can_decide', false)
        ->assertJsonPath('data.business.gstin', '•••••••••••F1Z5')
        ->assertJsonPath('data.business.pan', '••••••234F')
        ->assertJsonPath('data.owner.phone', '+91 98••• ••101')
        ->assertJsonPath('data.owner.email', 'l••••@example.com')
        ->assertJsonPath('data.bank_account', ['name' => 'L•••••• R••', 'account_number' => '••••••••4321', 'ifsc' => '•••••••0000']);
    expect($response->getContent())->not->toContain('ABCDE1234F')->not->toContain('9800000101');

    foreach (['approve', 'reject', 'request-changes', 'reveal-bank-account'] as $action) {
        $head->postJson(applicationPath($own, $action), ['submit_count' => 1])->assertForbidden();
    }
    $head->patchJson(applicationPath($own, 'documents/'.$own->documents()->first()->id), ['mark' => 'ok'])->assertForbidden();
});

it('needs a login and the permission', function (): void {
    $application = VendorApplication::factory()->submitted()->create();

    $this->getJson(applicationPath($application))->assertUnauthorized();
    $this->postJson(applicationPath($application, 'approve'), ['submit_count' => 1])->assertUnauthorized();
    storeStaff('support')->getJson('/admin/v1/partners/applications')->assertForbidden();
    storeStaff('store_manager', 'stores', [], ['01JSTORE'])->getJson(applicationPath($application))->assertForbidden();
});

it('hides drafts and unknown ids', function (): void {
    $draft = VendorApplication::factory()->withDocuments(DocumentMark::Ok)->create();
    $admin = storeStaff('admin');

    $admin->getJson(applicationPath($draft))->assertNotFound();
    $admin->postJson(applicationPath($draft, 'approve'), ['submit_count' => 1])->assertNotFound();
    $admin->getJson('/admin/v1/partners/applications/'.strtolower((string) Str::ulid()))->assertNotFound();
});

// ---------- show

it('shows an application to an admin and audits it', function (): void {
    $application = VendorApplication::factory()->sellingMedicines()->submitted()->create(['bank_account_name' => 'Lakshmi Rao']);

    $response = storeStaff('admin')->getJson(applicationPath($application))->assertOk()
        ->assertJsonPath('data.number', $application->displayNumber())
        ->assertJsonPath('data.private_masked', false)
        ->assertJsonPath('data.can_decide', true)
        ->assertJsonPath('data.can_approve', false)
        ->assertJsonPath('data.business.gstin', $application->gstin)
        ->assertJsonPath('data.business.sells', ['grocery', 'basic_medicines'])
        ->assertJsonPath('data.owner.phone', $application->owner_phone)
        ->assertJsonPath('data.bank_account.account_number', '••••••••4321')
        ->assertJsonPath('data.documents.*.type', ['gst_certificate', 'pan_card', 'fssai_licence', 'bank_proof', 'address_proof', 'drug_licence'])
        ->assertJsonPath('data.checks', ['pan_matches_gstin' => true, 'gstin_state_matches_city' => true, 'tax_ids_unused' => true, 'bank_name_matches_legal_name' => false])
        ->assertJsonPath('data.history.0.status', 'submitted')
        ->assertJsonPath('data.history.0.by_vendor', true)
        ->assertJsonPath('data.history.0.by_name', 'Lakshmi Rao')
        ->assertJsonPath('data.vendor', null);
    // Where the file is stored is nobody's business.
    expect($response->getContent())->not->toContain('storage_key')->not->toContain('vendor-applications/');

    $entry = AuditEntry::query()->where('action', 'vendor_application.viewed')->sole();
    expect($entry->subject_id)->toBe($application->id)->and($entry->city_id)->toBe($application->city_id);
});

it('warns about details that do not fit together', function (): void {
    $delhi = City::factory()->create(['state' => IndianState::Delhi]);
    $application = VendorApplication::factory()->submitted()->create([
        'city_id' => $delhi->id, 'gstin' => '29ABCDE1234F1Z5', 'pan' => 'XYZDE1234F',
        'legal_name' => 'Sri Lakshmi Stores', 'bank_account_name' => 'SRI  LAKSHMI STORES.',
    ]);

    storeStaff('admin')->getJson(applicationPath($application))->assertOk()->assertJsonPath('data.checks', [
        'pan_matches_gstin' => false, 'gstin_state_matches_city' => false, 'tax_ids_unused' => true, 'bank_name_matches_legal_name' => true,
    ]);
});

it('stores tax and bank numbers encrypted', function (): void {
    $application = VendorApplication::factory()->create(['gstin' => '29ABCDE1234F1Z5', 'pan' => 'ABCDE1234F']);
    $row = (array) DB::table('partners.vendor_applications')->where('id', $application->id)->first();

    expect(json_encode($row))->not->toContain('ABCDE1234F')->not->toContain('000012344321')->not->toContain('11226999000123')
        ->and($application->refresh()->gstin)->toBe('29ABCDE1234F1Z5');
});

it('shows the full account number on request and audits every time', function (): void {
    $application = VendorApplication::factory()->submitted()->create();
    $admin = storeStaff('admin');

    $admin->postJson(applicationPath($application, 'reveal-bank-account'))->assertOk()->assertJsonPath('data.account_number', '000012344321');
    $admin->postJson(applicationPath($application, 'reveal-bank-account'))->assertOk();

    $entries = AuditEntry::query()->where('action', 'vendor_application.bank_account_shown')->get();
    expect($entries)->toHaveCount(2)->and($entries->toJson())->not->toContain('000012344321');
});

// ---------- marks

it('marks files with the name of who checked them', function (): void {
    $application = VendorApplication::factory()->submitted()->create();
    $documents = $application->documents()->get();
    $admin = storeStaff('admin');

    foreach ($documents as $index => $document) {
        $response = $admin->patchJson(applicationPath($application, "documents/{$document->id}"), ['mark' => 'ok'])->assertOk()
            ->assertJsonPath('data.documents_ok', $index + 1)
            ->assertJsonPath('data.can_approve', $index === 4);
    }
    $response->assertJsonPath('data.documents.0.marked_by', 'Ravi Kumar');

    $admin->patchJson(applicationPath($application, "documents/{$documents[0]->id}"), ['mark' => 'to_check'])->assertOk()
        ->assertJsonPath('data.can_approve', false)->assertJsonPath('data.documents_ok', 4);
    $admin->patchJson(applicationPath($application, "documents/{$documents[0]->id}"), ['mark' => 'fine'])->assertStatus(400);
    expect(AuditEntry::query()->where('action', 'vendor_application.document_marked')->count())->toBe(6);
});

it('does not mark files of another application or replaced files', function (): void {
    [$one, $two] = VendorApplication::factory()->submitted()->count(2)->create();
    $foreign = $two->documents()->firstOrFail();
    $replaced = $one->documents()->firstOrFail();
    $replaced->forceFill(['replaced_at' => now()])->save();
    $admin = storeStaff('admin');

    $admin->patchJson(applicationPath($one, "documents/{$foreign->id}"), ['mark' => 'ok'])->assertNotFound();
    $admin->patchJson(applicationPath($one, "documents/{$replaced->id}"), ['mark' => 'ok'])->assertNotFound();
    expect($foreign->refresh()->mark)->toBe(DocumentMark::ToCheck);
});

// ---------- request changes

it('asks for changes and tells the vendor', function (): void {
    $application = VendorApplication::factory()->submitted(DocumentMark::Ok)->create(['owner_email' => 'lr@example.com']);

    storeStaff('admin')->postJson(applicationPath($application, 'request-changes'), ['submit_count' => 1, 'changes' => [
        ['item' => 'fssai_licence', 'reason' => 'details_do_not_match', 'message' => '  Shows your old  address. '],
        ['item' => 'shop_address', 'reason' => 'other', 'message' => 'Please add the shop number.'],
    ]])->assertOk()
        ->assertJsonPath('data.status', 'changes_requested')
        ->assertJsonPath('data.can_decide', false)
        ->assertJsonPath('data.documents_ok', 4)
        ->assertJsonPath('data.documents.2.mark', 'needs_change')
        ->assertJsonPath('data.history.0.by_name', 'Ravi Kumar')
        ->assertJsonPath('data.history.0.requested_changes.0', ['item' => 'fssai_licence', 'reason' => 'details_do_not_match', 'message' => 'Shows your old address.']);

    expect($this->sms->sent)->toHaveCount(1)
        ->and($this->sms->sent[0]['phone'])->toBe($application->owner_phone)
        ->and($this->sms->sent[0]['message'])->toContain('fix 2 things')->toContain((string) $application->displayNumber());
    Notification::assertSentOnDemand(VendorApplicationMail::class, function (VendorApplicationMail $mail, array $channels, object $to): bool {
        return $to->routes['mail'] === 'lr@example.com'
            && in_array('- FSSAI licence: Details do not match', $mail->lines, true)
            && ! str_contains(implode(' ', $mail->lines), 'old address');
    });

    $entry = AuditEntry::query()->where('action', 'vendor_application.changes_requested')->sole();
    expect($entry->changes['requested_changes']['to'])->toBe(['FSSAI licence: Details do not match', 'Shop address: Other'])
        ->and($entry->actor_id)->not->toBeNull();
});

it('checks the list of changes', function (array $changes, string $field, string $message): void {
    $application = VendorApplication::factory()->submitted()->create();

    $errors = storeErrors(storeStaff('admin')->postJson(applicationPath($application, 'request-changes'), ['submit_count' => 1, 'changes' => $changes]));
    expect($errors)->toMatchArray([$field => $message])->and($application->refresh()->status)->toBe(VendorApplicationStatus::Submitted);
})->with([
    'empty' => [[], 'changes', 'Pick at least one thing the vendor must change.'],
    'no reason' => [[['item' => 'pan_card']], 'changes.0.reason', 'Pick a reason.'],
    'other without message' => [[['item' => 'pan_card', 'reason' => 'other', 'message' => ' ']], 'changes.0.message', 'Write a message when the reason is Other.'],
    'twice' => [[['item' => 'city', 'reason' => 'expired'], ['item' => 'city', 'reason' => 'expired']], 'changes.0.item', 'Each item can be in the list once.'],
    'a file they do not need' => [[['item' => 'drug_licence', 'reason' => 'expired']], 'changes.0.item', 'Drug licence is not needed for this business.'],
]);

it('does not forget a file that is marked needs change', function (): void {
    $application = VendorApplication::factory()->submitted()->create();
    $application->documents()->firstOrFail()->markAs(DocumentMark::NeedsChange, null, 'Ravi Kumar');

    $errors = storeErrors(storeStaff('admin')->postJson(applicationPath($application, 'request-changes'),
        ['submit_count' => 1, 'changes' => [['item' => 'city', 'reason' => 'details_do_not_match']]]));
    expect($errors['changes'])->toContain('is marked Needs change')->and($this->sms->sent)->toBe([]);
});

// ---------- reject

it('rejects with a reason for the vendor and a note for staff', function (): void {
    $application = VendorApplication::factory()->submitted()->create();
    $note = str_repeat('Licence belongs to another shop. ', 9);

    storeStaff('admin')->postJson(applicationPath($application, 'reject'), ['submit_count' => 1, 'reason' => 'fake_document', 'note' => $note])->assertOk()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.history.0.reject_reason', 'fake_document')
        ->assertJsonPath('data.history.0.note', trim($note));

    expect($this->sms->sent)->toHaveCount(1)->and($this->sms->sent[0]['message'])->not->toContain('Licence');
    Notification::assertSentOnDemand(VendorApplicationMail::class, fn (VendorApplicationMail $mail): bool => in_array('Reason: Fake or altered document.', $mail->lines, true)
        && ! str_contains(implode(' ', $mail->lines), 'another shop'));
    expect(AuditEntry::query()->where('action', 'vendor_application.rejected')->sole()->reason)->toBe('Fake or altered document');
});

it('needs a reason, and a note for some reasons', function (): void {
    $application = VendorApplication::factory()->submitted()->create();
    $admin = storeStaff('admin');

    expect(storeErrors($admin->postJson(applicationPath($application, 'reject'), ['submit_count' => 1])))->toHaveKey('reason', 'Pick a reason.')
        ->and(storeErrors($admin->postJson(applicationPath($application, 'reject'), ['submit_count' => 1, 'reason' => 'other'])))->toHaveKey('note')
        ->and(storeErrors($admin->postJson(applicationPath($application, 'reject'), ['reason' => 'vendor_withdrew'])))->toHaveKey('submit_count');
    $admin->postJson(applicationPath($application, 'reject'), ['submit_count' => 1, 'reason' => 'vendor_withdrew'])->assertOk();
});

// ---------- state machine over HTTP

it('refuses every decision on an application that does not wait for one', function (string $status, string $code): void {
    $application = VendorApplication::factory()->submitted(DocumentMark::Ok)->create();
    $application->forceFill(['status' => $status])->save();
    $admin = storeStaff('admin');
    $bodies = [
        'approve' => [],
        'reject' => ['reason' => 'not_eligible'],
        'request-changes' => ['changes' => [['item' => 'pan_card', 'reason' => 'expired']]],
    ];

    foreach ($bodies as $action => $body) {
        $admin->postJson(applicationPath($application, $action), ['submit_count' => 1, ...$body])->assertStatus(409)->assertJsonPath('code', $code);
    }
    $admin->patchJson(applicationPath($application, 'documents/'.$application->documents()->firstOrFail()->id), ['mark' => 'needs_change'])
        ->assertStatus(409)->assertJsonPath('code', $code);

    expect($application->refresh()->status->value)->toBe($status)->and($application->events()->count())->toBe(1)->and($this->sms->sent)->toBe([]);
})->with([
    ['changes_requested', 'VENDOR_APPLICATION_WAITING_FOR_VENDOR'],
    ['approved', 'VENDOR_APPLICATION_ALREADY_DECIDED'],
    ['rejected', 'VENDOR_APPLICATION_ALREADY_DECIDED'],
]);

it('comes back after changes: same number, asked files to check again, old pages refused', function (): void {
    $application = VendorApplication::factory()->submitted(DocumentMark::Ok)->create();
    $number = $application->displayNumber();
    $admin = storeStaff('admin');
    $admin->postJson(applicationPath($application, 'request-changes'), ['submit_count' => 1, 'changes' => [['item' => 'bank_proof', 'reason' => 'unreadable']]])->assertOk();

    app(SubmitApplication::class)($application);

    $admin->getJson(applicationPath($application))->assertOk()
        ->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.submit_count', 2)->assertJsonPath('data.number', $number)
        ->assertJsonPath('data.documents.*.mark', ['ok', 'ok', 'ok', 'to_check', 'ok'])
        ->assertJsonPath('data.history.*.status', ['submitted', 'changes_requested', 'submitted']);

    // A page opened before the vendor sent it again.
    $admin->postJson(applicationPath($application, 'reject'), ['submit_count' => 1, 'reason' => 'not_eligible'])
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_APPLICATION_SENT_AGAIN');
    expect(fn () => app(SubmitApplication::class)($application))->toThrow('This application was sent already.');
});
