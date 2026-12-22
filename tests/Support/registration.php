<?php

declare(strict_types=1);

use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

/*
 * Helpers of the vendor registration tests (KAN-316). Each test file loads them itself, so it also runs alone.
 */
require_once __DIR__.'/partners.php';

const APPLICANT = '+919876543210';
const REGISTRATION = '/vendor/v1/partners/registration';
const OWN_APPLICATION = '/vendor/v1/partners/application';

function fakeSms(): FakeSmsSender
{
    $sms = new FakeSmsSender;
    app()->instance(SmsSender::class, $sms);

    return $sms;
}

/** The real "local" disk with its signed links, in a folder of its own. */
function useTemporaryKycDisk(): string
{
    $root = sys_get_temp_dir().'/kyc-'.bin2hex(random_bytes(6));
    config(['filesystems.disks.local.root' => $root]);
    Storage::forgetDisk('local');

    return $root;
}

function removeTemporaryKycDisk(string $root): void
{
    (new Filesystem)->deleteDirectory($root);
}

/** Confirms the number with the code from the SMS. */
function openRegistration(FakeSmsSender $sms, string $phone = APPLICANT): TestResponse
{
    test()->travel(31)->seconds();
    test()->postJson(REGISTRATION.'/otp/request', ['phone' => $phone])->assertStatus(202);

    return test()->postJson(REGISTRATION.'/otp/verify', ['phone' => $phone, 'code' => $sms->lastCode($phone)]);
}

/** Signs in as this applicant. */
function applicant(FakeSmsSender $sms, string $phone = APPLICANT): TestCase
{
    $token = openRegistration($sms, $phone)->assertOk()->json('data.access_token');
    test()->applicantToken = $token;

    return asApplicant();
}

/** Back to the applicant after a request as staff: the signed-in user is shared by the whole test. */
function asApplicant(): TestCase
{
    app('auth')->forgetGuards();

    return test()->withToken(test()->applicantToken);
}

/** @return array<string, array<string, mixed>> what a grocery shop types, per step */
function registrationSteps(City $city): array
{
    return [
        'business' => [
            'shop_name' => 'Lakshmi Fresh', 'legal_name' => 'Sri Lakshmi Stores', 'business_type' => 'proprietorship', 'city_id' => $city->id,
            'building_street' => '18, 4th Cross', 'area' => 'Jayanagar', 'pincode' => '560011', 'sells' => ['dairy', 'grocery'], 'delivery_mode' => 'own_delivery',
        ],
        'owner' => ['owner_name' => 'Lakshmi Rao', 'owner_email' => 'Lakshmi@Example.com'],
        'documents' => [
            'gstin' => '29abcde1234f1z5', 'pan' => 'ABCDE 1234 F', 'fssai_number' => '1122 3344 5566 77',
            'fssai_valid_until' => now()->addYear()->toDateString(), 'address_proof_type' => 'electricity_bill',
        ],
        'bank' => [
            'bank_account_name' => 'Sri Lakshmi Stores', 'bank_account_number' => '1234 5678 4321', 'bank_account_number_confirmation' => '123456784321', 'bank_ifsc' => 'hdfc0001234',
        ],
    ];
}

function pdfFile(string $extra = ''): string
{
    return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n{$extra}trailer\n<< /Root 1 0 R >>\n%%EOF\n";
}

/** Asks for a link, sends the file to it, as the browser does. Returns the id of the upload. */
function sendFile(string $type, string $contents, string $name = 'scan.pdf', string $contentType = 'application/pdf'): string
{
    $link = test()->postJson(OWN_APPLICATION.'/uploads', [
        'type' => $type, 'file_name' => $name, 'content_type' => $contentType, 'size_bytes' => min(max(strlen($contents), 1), 5 * 1024 * 1024),
    ])->assertCreated()->json('data');

    test()->call('PUT', $link['url'], content: $contents)->assertSuccessful();

    return $link['id'];
}

function uploadFile(string $type, ?string $contents = null, string $name = 'scan.pdf', string $contentType = 'application/pdf'): TestResponse
{
    $id = sendFile($type, $contents ?? pdfFile(), $name, $contentType);

    return test()->postJson(OWN_APPLICATION."/uploads/{$id}/complete");
}

/** Every step and every file of a grocery shop, ready to submit. */
function fillRegistration(City $city): void
{
    foreach (registrationSteps($city) as $step => $values) {
        test()->patchJson(OWN_APPLICATION."/{$step}", [...$values, 'complete' => false])->assertOk();
    }
    foreach (['gst_certificate', 'pan_card', 'fssai_licence', 'address_proof', 'bank_proof'] as $type) {
        uploadFile($type)->assertCreated();
    }
}

function submitRegistration(): TestResponse
{
    return test()->postJson(OWN_APPLICATION.'/submit', ['details_confirmed' => true, 'terms_accepted' => true]);
}

function ownApplication(string $phone = APPLICANT): VendorApplication
{
    return VendorApplication::query()->where('owner_phone', $phone)->orderByDesc('id')->firstOrFail();
}
