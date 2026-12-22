<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorApplicantSession;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Infrastructure\Notifications\VendorApplicationMail;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/../../Support/registration.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    $this->sms = fakeSms();
    $this->kycRoot = useTemporaryKycDisk();
    $this->city = City::factory()->create(['name' => 'Bengaluru']);
});

afterEach(fn () => removeTemporaryKycDisk($this->kycRoot));

/** Sends the application, then staff ask for these changes. Leaves the applicant signed in. */
function changesAsked(array $changes): void
{
    applicant(test()->sms);
    fillRegistration(test()->city);
    submitRegistration()->assertOk();
    askChanges($changes);
}

function askChanges(array $changes): void
{
    $application = ownApplication();
    storeStaff('super_admin')->postJson(applicationPath($application, 'request-changes'), ['submit_count' => $application->submit_count, 'changes' => $changes])->assertOk();
    asApplicant();
}

// ---- Code and session

it('starts an application with a code sent to the mobile', function (): void {
    $this->postJson(REGISTRATION.'/otp/request', ['phone' => '98765 43210'])
        ->assertStatus(202)->assertJsonPath('data.phone', APPLICANT)->assertJsonPath('data.resends_left', 3);
    expect(VendorApplication::query()->count())->toBe(0);

    $data = $this->postJson(REGISTRATION.'/otp/verify', ['phone' => APPLICANT, 'code' => $this->sms->lastCode(APPLICANT)])
        ->assertOk()
        ->assertJsonPath('data.is_new', true)
        ->assertJsonPath('data.application.status', 'draft')
        ->assertJsonPath('data.application.number', null)
        ->assertJsonPath('data.application.next_step', 'business')
        ->assertJsonPath('data.application.complete_steps', [])
        ->assertJsonPath('data.application.owner.owner_phone', APPLICANT)
        ->json('data');

    // Only the hash is stored.
    expect(VendorApplicantSession::query()->sole()->token_hash)->not->toContain($data['access_token'])
        ->and($data['access_token'])->toStartWith('qcvp_');
});

it('refuses a wrong mobile, a wrong code and a used code', function (): void {
    storeErrors($this->postJson(REGISTRATION.'/otp/request', ['phone' => '12345']));
    $this->postJson(REGISTRATION.'/otp/request', ['phone' => APPLICANT])->assertStatus(202);
    $code = $this->sms->lastCode(APPLICANT);

    $this->postJson(REGISTRATION.'/otp/verify', ['phone' => APPLICANT, 'code' => $code === '111111' ? '222222' : '111111'])
        ->assertStatus(400)->assertJsonPath('code', 'OTP_INVALID');
    $this->postJson(REGISTRATION.'/otp/verify', ['phone' => APPLICANT, 'code' => $code])->assertOk();
    $this->postJson(REGISTRATION.'/otp/verify', ['phone' => APPLICANT, 'code' => $code])
        ->assertStatus(400)->assertJsonPath('code', 'OTP_EXPIRED');
});

it('keeps registration codes and customer login codes apart', function (): void {
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => APPLICANT])->assertStatus(202);
    $this->postJson(REGISTRATION.'/otp/verify', ['phone' => APPLICANT, 'code' => $this->sms->lastCode(APPLICANT)])->assertStatus(400);

    $this->travel(31)->seconds();
    $this->postJson(REGISTRATION.'/otp/request', ['phone' => APPLICANT])->assertStatus(202);
    $this->postJson('/customer/v1/auth/otp/verify', ['phone' => APPLICANT, 'code' => $this->sms->lastCode(APPLICANT)])->assertStatus(400);

    expect(VendorApplication::query()->count())->toBe(0);
});

it('opens the same draft when the vendor comes back', function (): void {
    applicant($this->sms)->patchJson(OWN_APPLICATION.'/owner', ['owner_name' => 'Lakshmi Rao', 'complete' => false])->assertOk();

    openRegistration($this->sms)->assertOk()
        ->assertJsonPath('data.is_new', false)
        ->assertJsonPath('data.application.owner.owner_name', 'Lakshmi Rao');
    expect(VendorApplication::query()->count())->toBe(1);
});

it('sends a number with a vendor login to sign in, but only after the right code', function (): void {
    VendorUser::factory()->owner()->create(['phone' => APPLICANT]);

    openRegistration($this->sms)->assertStatus(409)->assertJsonPath('code', 'VENDOR_LOGIN_EXISTS');
    expect(VendorApplication::query()->count())->toBe(0)->and(VendorApplicantSession::query()->count())->toBe(0);
});

it('needs a session of its own kind', function (): void {
    $this->getJson(OWN_APPLICATION)->assertStatus(401);
    $this->withToken('qcvp_made-up')->getJson(OWN_APPLICATION)->assertStatus(401);

    // An applicant is not a vendor yet.
    applicant($this->sms)->getJson('/vendor/v1/auth/me')->assertStatus(401);
});

it('ends a session after 8 idle hours, after 7 days and on exit', function (): void {
    applicant($this->sms);
    foreach (range(1, 2) as $ignored) {
        $this->travel(7)->hours();
        app('auth')->forgetGuards();
        $this->getJson(OWN_APPLICATION)->assertOk();
    }
    $this->travel(481)->minutes();
    app('auth')->forgetGuards();
    $this->getJson(OWN_APPLICATION)->assertStatus(401);

    applicant($this->sms);
    VendorApplicantSession::query()->update(['last_used_at' => now()->addDays(8), 'expires_at' => now()->addDays(7)]);
    $this->travel(8)->days();
    app('auth')->forgetGuards();
    $this->getJson(OWN_APPLICATION)->assertStatus(401);

    applicant($this->sms)->postJson(REGISTRATION.'/logout')->assertNoContent();
    app('auth')->forgetGuards();
    $this->getJson(OWN_APPLICATION)->assertStatus(401);
});

it('allows one open application per mobile in the database too', function (): void {
    VendorApplication::factory()->create(['owner_phone' => APPLICANT]);
    VendorApplication::factory()->create(['owner_phone' => APPLICANT]);
})->throws(UniqueConstraintViolationException::class);

// ---- Steps

it('saves each step cleaned up and tells the next one', function (): void {
    applicant($this->sms);
    $steps = registrationSteps($this->city);

    $this->patchJson(OWN_APPLICATION.'/business', [...$steps['business'], 'shop_name' => '  Lakshmi   Fresh ', 'complete' => true])->assertOk()
        ->assertJsonPath('data.business.shop_name', 'Lakshmi Fresh')
        ->assertJsonPath('data.business.city_name', 'Bengaluru')
        ->assertJsonPath('data.business.sells', ['grocery', 'dairy'])
        ->assertJsonPath('data.required_files', ['gst_certificate', 'pan_card', 'fssai_licence', 'bank_proof', 'address_proof'])
        ->assertJsonPath('data.complete_steps', ['business'])
        ->assertJsonPath('data.next_step', 'owner');
    $this->patchJson(OWN_APPLICATION.'/owner', [...$steps['owner'], 'complete' => true])->assertOk()
        ->assertJsonPath('data.owner.owner_email', 'lakshmi@example.com')
        ->assertJsonPath('data.next_step', 'documents');

    foreach (['gst_certificate', 'pan_card', 'fssai_licence', 'address_proof', 'bank_proof'] as $type) {
        uploadFile($type)->assertCreated();
    }
    $this->patchJson(OWN_APPLICATION.'/documents', [...$steps['documents'], 'complete' => true])->assertOk()
        ->assertJsonPath('data.documents.gstin', '29ABCDE1234F1Z5')
        ->assertJsonPath('data.documents.pan', 'ABCDE1234F')
        ->assertJsonPath('data.documents.fssai_number', '11223344556677')
        ->assertJsonPath('data.next_step', 'bank');
    $this->patchJson(OWN_APPLICATION.'/bank', [...$steps['bank'], 'complete' => true])->assertOk()
        ->assertJsonPath('data.bank.bank_ifsc', 'HDFC0001234')
        ->assertJsonPath('data.bank.bank_account_number', '••••••••4321')
        ->assertJsonPath('data.next_step', 'review')
        ->assertJsonCount(5, 'data.files');

    expect(ownApplication()->bank_account_number)->toBe('123456784321');
});

it('keeps a half-typed step with "Save and exit", refuses it with "Save and continue"', function (): void {
    applicant($this->sms);

    $errors = storeErrors($this->patchJson(OWN_APPLICATION.'/documents', ['gstin' => '29ABC', 'pan' => 'ABC', 'complete' => true]));
    expect($errors)->toHaveKeys(['gstin', 'pan', 'address_proof_type', 'gst_certificate', 'pan_card', 'address_proof'])
        ->and($errors['pan'])->toBe('PAN is 5 letters, 4 digits, 1 letter.')
        ->and(ownApplication()->gstin)->toBeNull();

    $this->patchJson(OWN_APPLICATION.'/documents', ['gstin' => '29ABC', 'complete' => false])->assertOk()
        ->assertJsonPath('data.documents.gstin', '29ABC')->assertJsonPath('data.complete_steps', []);
});

it('checks the format of GSTIN, PAN, IFSC, account, pincode and licences', function (string $step, array $wrong, string $field): void {
    applicant($this->sms);
    $values = registrationSteps($this->city);
    $this->patchJson(OWN_APPLICATION.'/business', [...$values['business'], 'complete' => false])->assertOk();

    expect(storeErrors($this->patchJson(OWN_APPLICATION."/{$step}", [...$values[$step], ...$wrong, 'complete' => true])))->toHaveKey($field);
})->with([
    'GSTIN without Z' => ['documents', ['gstin' => '29ABCDE1234F1A5'], 'gstin'],
    'GSTIN too long' => ['documents', ['gstin' => '29ABCDE1234F1Z55'], 'gstin'],
    'PAN' => ['documents', ['pan' => '12345ABCDE'], 'pan'],
    'IFSC without zero' => ['bank', ['bank_ifsc' => 'HDFC1001234'], 'bank_ifsc'],
    'account with letters' => ['bank', ['bank_account_number' => '12345678AB', 'bank_account_number_confirmation' => '12345678AB'], 'bank_account_number'],
    'account too short' => ['bank', ['bank_account_number' => '12345678', 'bank_account_number_confirmation' => '12345678'], 'bank_account_number'],
    'account numbers differ' => ['bank', ['bank_account_number_confirmation' => '999999999'], 'bank_account_number_confirmation'],
    'pincode' => ['business', ['pincode' => '05600'], 'pincode'],
    'unknown city' => ['business', ['city_id' => '01hzzzzzzzzzzzzzzzzzzzzzzz'], 'city_id'],
    'nothing to sell' => ['business', ['sells' => []], 'sells'],
    'FSSAI number' => ['documents', ['fssai_number' => '123'], 'fssai_number'],
    'FSSAI ends too soon' => fn (): array => ['documents', ['fssai_valid_until' => now()->addDays(20)->toDateString()], 'fssai_valid_until'],
    'email' => ['owner', ['owner_email' => 'lakshmi@'], 'owner_email'],
]);

it('needs the account number twice, and keeps the saved one when it is left out', function (): void {
    applicant($this->sms);
    $bank = registrationSteps($this->city)['bank'];

    storeErrors($this->patchJson(OWN_APPLICATION.'/bank', ['bank_account_number' => '123456784321', 'complete' => false]));
    $this->patchJson(OWN_APPLICATION.'/bank', [...$bank, 'complete' => false])->assertOk();
    $this->patchJson(OWN_APPLICATION.'/bank', ['bank_ifsc' => 'ICIC0001234', 'complete' => false])->assertOk();

    expect(ownApplication())->bank_account_number->toBe('123456784321')->bank_ifsc->toBe('ICIC0001234');
});

it('refuses a shop name another vendor of the city has', function (): void {
    Vendor::factory()->create(['city_id' => $this->city->id, 'shop_name' => 'LAKSHMI fresh']);
    applicant($this->sms);
    $business = registrationSteps($this->city)['business'];

    expect(storeErrors($this->patchJson(OWN_APPLICATION.'/business', [...$business, 'complete' => true])))
        ->toBe(['shop_name' => 'This city already has a vendor with this name.']);
    $this->patchJson(OWN_APPLICATION.'/business', [...$business, 'city_id' => City::factory()->create()->id, 'complete' => true])->assertOk();
});

it('asks for a drug licence only from a shop with medicines', function (): void {
    applicant($this->sms)->patchJson(OWN_APPLICATION.'/business', [...registrationSteps($this->city)['business'], 'sells' => ['basic_medicines'], 'complete' => true])
        ->assertOk()->assertJsonPath('data.required_files', ['gst_certificate', 'pan_card', 'bank_proof', 'address_proof', 'drug_licence']);

    $errors = storeErrors($this->patchJson(OWN_APPLICATION.'/documents', ['complete' => true]));
    expect($errors)->toHaveKeys(['drug_licence', 'drug_licence_number', 'drug_licence_valid_until'])->not->toHaveKey('fssai_number');
});

// ---- Submit

it('submits a complete application once and says thanks', function (): void {
    applicant($this->sms);
    fillRegistration($this->city);
    expect(storeErrors($this->postJson(OWN_APPLICATION.'/submit', [])))->toHaveKeys(['details_confirmed', 'terms_accepted']);
    $sent = count($this->sms->sent);

    $data = submitRegistration()->assertOk()
        ->assertJsonPath('data.status', 'submitted')
        ->assertJsonPath('data.submit_count', 1)
        ->assertJsonPath('data.next_step', null)
        ->assertJsonPath('data.open_items', [])
        ->assertJsonPath('data.history.0.status', 'submitted')
        ->json('data');

    expect($data['number'])->toStartWith('VA-')
        ->and(ownApplication()->terms_accepted_at)->not->toBeNull()
        ->and($this->sms->sent)->toHaveCount($sent + 1)
        ->and($this->sms->sent[$sent]['message'])->toContain($data['number']);
    Notification::assertSentOnDemand(VendorApplicationMail::class, fn (VendorApplicationMail $mail, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === 'lakshmi@example.com');

    submitRegistration()->assertStatus(409)->assertJsonPath('code', 'VENDOR_APPLICATION_ALREADY_SUBMITTED');
    $this->patchJson(OWN_APPLICATION.'/owner', ['owner_name' => 'Other Name', 'complete' => false])->assertStatus(409);
    $this->postJson(OWN_APPLICATION.'/uploads', ['type' => 'pan_card', 'file_name' => 'a.pdf', 'content_type' => 'application/pdf', 'size_bytes' => 10])->assertStatus(409);
    expect($this->sms->sent)->toHaveCount($sent + 1);
});

it('lists everything that is missing on submit', function (): void {
    applicant($this->sms);
    fillRegistration($this->city);
    ownApplication()->documents()->where('type', 'pan_card')->delete();
    ownApplication()->forceFill(['area' => null])->save();

    submitRegistration()->assertStatus(409)->assertJsonPath('code', 'VENDOR_APPLICATION_INCOMPLETE')
        ->assertJsonPath('missing', [
            ['step' => 'documents', 'item' => 'pan_card', 'field' => 'pan_card', 'message' => 'Add your PAN card.'],
            ['step' => 'business', 'item' => 'shop_address', 'field' => 'area', 'message' => 'Enter the area.'],
        ]);
    expect(ownApplication()->status)->toBe(VendorApplicationStatus::Draft);
});

// ---- Changes

it('lets the vendor change only what staff asked for, then send again', function (): void {
    changesAsked([
        ['item' => 'pan_card', 'reason' => 'unreadable', 'message' => 'Please scan it again.'],
        ['item' => 'shop_address', 'reason' => 'details_do_not_match', 'message' => 'The street is missing.'],
    ]);

    $this->getJson(OWN_APPLICATION)->assertOk()
        ->assertJsonPath('data.status', 'changes_requested')
        ->assertJsonPath('data.requested_changes.0.message', 'Please scan it again.')
        ->assertJsonPath('data.requested_changes.0.fixed', false)
        ->assertJsonCount(2, 'data.open_items')
        ->assertDontSee('Ravi Kumar');

    $this->patchJson(OWN_APPLICATION.'/business', ['shop_name' => 'New name', 'complete' => false])
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_APPLICATION_ITEM_LOCKED')->assertJsonPath('item', 'shop_name');
    $this->postJson(OWN_APPLICATION.'/uploads', ['type' => 'gst_certificate', 'file_name' => 'a.pdf', 'content_type' => 'application/pdf', 'size_bytes' => 10])
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_APPLICATION_ITEM_LOCKED');

    // The whole form comes back, with only the address changed.
    $this->patchJson(OWN_APPLICATION.'/business', [...registrationSteps($this->city)['business'], 'building_street' => '20, 5th Main', 'complete' => true])->assertOk();
    $this->postJson(OWN_APPLICATION.'/submit')->assertStatus(409)
        ->assertJsonPath('code', 'VENDOR_APPLICATION_NOT_ALL_FIXED')->assertJsonPath('items', ['pan_card']);

    uploadFile('pan_card', name: 'pan-new.pdf')->assertCreated();
    $this->postJson(OWN_APPLICATION.'/submit')->assertOk()
        ->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.submit_count', 2)->assertJsonPath('data.requested_changes', []);
    expect(end($this->sms->sent)['message'])->toContain('we got your changes');
});

it('asks for the fix again when staff ask a second time', function (): void {
    changesAsked([['item' => 'owner_name', 'reason' => 'details_do_not_match', 'message' => 'Use the name on the PAN card.']]);
    $this->patchJson(OWN_APPLICATION.'/owner', ['owner_name' => 'Lakshmi N Rao', 'complete' => true])->assertOk()->assertJsonPath('data.requested_changes.0.fixed', true);
    $this->postJson(OWN_APPLICATION.'/submit')->assertOk();
    askChanges([['item' => 'owner_name', 'reason' => 'details_do_not_match', 'message' => 'Still not the same.']]);

    $this->postJson(OWN_APPLICATION.'/submit')->assertStatus(409)->assertJsonPath('items', ['owner_name']);
});

// ---- After a decision

it('shows the reject reason without the internal note, and starts again from the typed details', function (): void {
    applicant($this->sms);
    fillRegistration($this->city);
    $this->postJson(OWN_APPLICATION.'/start-new')->assertStatus(409)->assertJsonPath('code', 'VENDOR_APPLICATION_NOT_REJECTED');
    submitRegistration()->assertOk();
    $old = ownApplication();
    storeStaff('super_admin')->postJson(applicationPath($old, 'reject'), ['submit_count' => 1, 'reason' => 'fake_document', 'note' => 'Looks edited'])->assertOk();
    asApplicant();

    $this->getJson(OWN_APPLICATION)->assertOk()->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.reject_reason', 'fake_document')->assertDontSee('Looks edited');
    $this->patchJson(OWN_APPLICATION.'/owner', ['owner_name' => 'X Y', 'complete' => false])->assertStatus(409)->assertJsonPath('code', 'VENDOR_APPLICATION_ALREADY_DECIDED');

    $this->postJson(OWN_APPLICATION.'/start-new')->assertCreated()
        ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.number', null)->assertJsonPath('data.submit_count', 0)
        ->assertJsonPath('data.business.shop_name', 'Lakshmi Fresh')->assertJsonPath('data.bank.bank_account_number', '••••••••4321')
        ->assertJsonPath('data.files', []);
    expect(ownApplication())->previous_application_id->toBe($old->id)->terms_accepted_at->toBeNull()->fixed_items->toBe([]);

    app('auth')->forgetGuards();
    $this->getJson(OWN_APPLICATION)->assertOk()->assertJsonPath('data.status', 'draft');
});

it('shows an approved owner the status until the password is set', function (): void {
    applicant($this->sms);
    fillRegistration($this->city);
    submitRegistration()->assertOk();
    $application = ownApplication();
    $application->documents()->update(['mark' => 'ok']);
    storeStaff('super_admin')->postJson(applicationPath($application, 'approve'), ['submit_count' => 1])->assertSuccessful();
    app('auth')->forgetGuards();

    openRegistration($this->sms)->assertOk()->assertJsonPath('data.application.status', 'approved');

    VendorUser::query()->where('phone', APPLICANT)->update(['status' => 'active']);
    openRegistration($this->sms)->assertStatus(409)->assertJsonPath('code', 'VENDOR_LOGIN_EXISTS');
});

it('lists the cities for the form without a login', function (): void {
    City::factory()->create(['name' => 'Ahmedabad']);

    $this->getJson('/vendor/v1/stores/cities')->assertOk()
        ->assertJsonPath('data.0.name', 'Ahmedabad')->assertJsonPath('data.1.id', $this->city->id)
        ->assertJsonStructure(['data' => [['id', 'name', 'state', 'status']]]);
});
