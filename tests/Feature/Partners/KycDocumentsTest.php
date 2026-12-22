<?php

declare(strict_types=1);

use App\Modules\Partners\Application\Documents\DocumentFiles;
use App\Modules\Partners\Domain\Models\VendorApplicantSession;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use App\Modules\Partners\Domain\Models\VendorApplicationUpload;
use App\Modules\Stores\Domain\Models\City;
use Aws\CommandInterface;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/../../Support/registration.php';

uses(RefreshDatabase::class);

const MB = 1024 * 1024;

beforeEach(function (): void {
    Notification::fake();
    $this->sms = fakeSms();
    $this->kycRoot = useTemporaryKycDisk();
    $this->city = City::factory()->create();
});

afterEach(fn () => removeTemporaryKycDisk($this->kycRoot));

/** @return list<string> all files in the private disk */
function kycFiles(): array
{
    return Storage::disk('local')->allFiles();
}

it('takes a file through a signed link and shows it only through another one', function (): void {
    applicant($this->sms);
    $document = uploadFile('pan_card', $file = pdfFile(), 'My PAN "card" ₹.pdf')->assertCreated()
        ->assertJsonPath('data.type', 'pan_card')->assertJsonPath('data.mime_type', 'application/pdf')
        ->assertJsonPath('data.size_bytes', strlen($file))->json('data');

    $url = $this->postJson(OWN_APPLICATION."/documents/{$document['id']}/link")->assertOk()->json('data.url');
    $opened = $this->get($url)->assertOk();
    expect($opened->streamedContent())->toBe($file)
        ->and($opened->headers->get('content-disposition'))->toStartWith('inline');

    // Private: not without the signature, not with a changed one, not after 5 minutes.
    $this->get(strtok($url, '?'))->assertStatus(403);
    $this->get($url.'0')->assertStatus(403);
    $this->travel(301)->seconds();
    $this->get($url)->assertStatus(403);
});

it('takes JPG and PNG photos and trusts the file, not the name', function (): void {
    applicant($this->sms);
    $image = imagecreatetruecolor(4, 4);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    ob_start();
    imagejpeg($image);
    $jpg = (string) ob_get_clean();

    uploadFile('pan_card', $png, 'pan.png', 'image/png')->assertCreated()->assertJsonPath('data.mime_type', 'image/png');
    uploadFile('gst_certificate', $jpg, 'gst.pdf', 'application/pdf')->assertCreated()->assertJsonPath('data.mime_type', 'image/jpeg');
});

it('refuses a wrong type or more than 5 MB before the upload', function (array $wrong, string $field, string $message): void {
    applicant($this->sms);

    expect(storeErrors($this->postJson(OWN_APPLICATION.'/uploads', [
        'type' => 'pan_card', 'file_name' => 'pan.pdf', 'content_type' => 'application/pdf', 'size_bytes' => 5 * MB, ...$wrong,
    ])))->toBe([$field => $message]);
    expect(VendorApplicationUpload::query()->count())->toBe(0);
})->with([
    'Word file' => [['content_type' => 'application/msword'], 'content_type', 'Send a PDF, JPG or PNG.'],
    'web page' => [['content_type' => 'text/html'], 'content_type', 'Send a PDF, JPG or PNG.'],
    'over 5 MB' => [['size_bytes' => 5 * MB + 1], 'size_bytes', 'The limit is 5 MB. Send a smaller scan or a photo.'],
    'empty' => [['size_bytes' => 0], 'size_bytes', 'This file is empty.'],
    'unknown document' => [['type' => 'selfie'], 'type', 'Pick which document this is.'],
    'not needed for this shop' => [['type' => 'drug_licence'], 'type', 'This file is not needed for what you sell.'],
]);

it('refuses a wrong file after the upload too and deletes it', function (Closure $contents, string $code): void {
    applicant($this->sms);

    uploadFile('pan_card', $contents())->assertStatus(400)->assertJsonPath('code', $code);
    expect(kycFiles())->toBe([])->and(VendorApplicationDocument::query()->count())->toBe(0)->and(VendorApplicationUpload::query()->count())->toBe(0);
})->with([
    'over 5 MB, whatever size was announced' => [fn (): string => str_pad(pdfFile(), 5 * MB + 1, "\n"), 'DOCUMENT_TOO_LARGE'],
    'a web page called .pdf' => [fn (): string => '<!DOCTYPE html><html><script>alert(1)</script></html>', 'DOCUMENT_TYPE_NOT_ALLOWED'],
    'a program called .pdf' => [fn (): string => "MZ\x90\x00".str_repeat("\x00", 200), 'DOCUMENT_TYPE_NOT_ALLOWED'],
    'a PDF with a password' => [fn (): string => pdfFile("5 0 obj << /Filter /Standard >> endobj\ntrailer << /Encrypt 5 0 R >>\n"), 'DOCUMENT_LOCKED'],
]);

it('takes a file of exactly 5 MB', function (): void {
    applicant($this->sms);
    uploadFile('pan_card', str_pad(pdfFile(), 5 * MB, "\n"))->assertCreated()->assertJsonPath('data.size_bytes', 5 * MB);
});

it('waits for the file and finishes an upload once', function (): void {
    applicant($this->sms);
    $link = $this->postJson(OWN_APPLICATION.'/uploads', ['type' => 'pan_card', 'file_name' => 'C:\\scans\\pan.pdf', 'content_type' => 'application/pdf', 'size_bytes' => 100])
        ->assertCreated()->assertJsonPath('data.method', 'PUT')->assertJsonPath('data.headers', ['Content-Type' => 'application/pdf'])->json('data');
    $finish = OWN_APPLICATION."/uploads/{$link['id']}/complete";

    $this->postJson($finish)->assertStatus(409)->assertJsonPath('code', 'DOCUMENT_NOT_UPLOADED');
    $this->call('PUT', $link['url'], content: pdfFile())->assertSuccessful();
    $this->postJson($finish)->assertCreated()->assertJsonPath('data.file_name', 'pan.pdf');
    $this->postJson($finish)->assertStatus(404);

    // The old link still writes, but not to the checked file.
    $this->call('PUT', $link['url'], content: 'something else')->assertSuccessful();
    $key = VendorApplicationDocument::query()->sole()->storage_key;
    expect(Storage::disk('local')->get($key))->toBe(pdfFile());
});

it('replaces a file: deleted in a draft, kept for staff after the first submit', function (): void {
    applicant($this->sms);
    $first = uploadFile('pan_card')->assertCreated()->json('data.id');
    uploadFile('pan_card', name: 'second.pdf')->assertCreated();
    $this->postJson(OWN_APPLICATION."/documents/{$first}/link")->assertStatus(404);
    expect(kycFiles())->toHaveCount(1)->and(VendorApplicationDocument::query()->sole()->file_name)->toBe('second.pdf');

    fillRegistration($this->city);
    submitRegistration()->assertOk();
    $application = ownApplication();
    storeStaff('super_admin')->postJson(applicationPath($application, 'request-changes'), [
        'submit_count' => 1, 'changes' => [['item' => 'pan_card', 'reason' => 'unreadable', 'message' => 'Scan it again.']],
    ])->assertOk();
    asApplicant();

    uploadFile('pan_card', name: 'third.pdf')->assertCreated();
    expect(kycFiles())->toHaveCount(6)
        ->and(VendorApplicationDocument::query()->where('type', 'pan_card')->whereNotNull('replaced_at')->count())->toBe(1);
    $this->getJson(OWN_APPLICATION)->assertJsonCount(5, 'data.files');
});

it('hides files and uploads of another applicant', function (): void {
    applicant($this->sms);
    $document = uploadFile('pan_card')->json('data.id');
    $upload = sendFile('gst_certificate', pdfFile());

    applicant($this->sms, '+919876500000');
    $this->postJson(OWN_APPLICATION."/documents/{$document}/link")->assertStatus(404);
    $this->postJson(OWN_APPLICATION."/uploads/{$upload}/complete")->assertStatus(404);
});

it('gives admins a link and writes it to the audit log, and nobody else', function (): void {
    applicant($this->sms);
    fillRegistration($this->city);
    submitRegistration()->assertOk();
    $application = ownApplication();
    $other = VendorApplication::factory()->submitted()->create();
    $document = $application->documents()->where('type', 'pan_card')->sole();
    $path = applicationPath($application, "documents/{$document->id}/link");

    $this->postJson($path)->assertStatus(401);
    storeStaff('city_head', 'city', [$this->city->id])->postJson($path)->assertStatus(403);
    $url = storeStaff('super_admin')->postJson($path)->assertOk()->json('data.url');
    expect($this->get($url)->assertOk()->streamedContent())->toBe(pdfFile());
    $this->assertDatabaseHas('identity.audit_entries', ['action' => 'vendor_application.document_opened', 'subject_id' => $application->id]);

    storeStaff('super_admin')->postJson(applicationPath($other, "documents/{$document->id}/link"))->assertStatus(404);
});

it('limits upload links per hour', function (): void {
    config(['api.rate_limits.vendor_uploads_per_hour' => 2]);
    applicant($this->sms);
    $body = ['type' => 'pan_card', 'file_name' => 'pan.pdf', 'content_type' => 'application/pdf', 'size_bytes' => 100];

    $this->postJson(OWN_APPLICATION.'/uploads', $body)->assertCreated();
    $this->postJson(OWN_APPLICATION.'/uploads', $body)->assertCreated();
    $this->postJson(OWN_APPLICATION.'/uploads', $body)->assertStatus(429);
});

it('deletes drafts nobody touched for 30 days, unfinished uploads and ended sessions', function (): void {
    applicant($this->sms);
    uploadFile('pan_card')->assertCreated();
    $sent = VendorApplication::factory()->submitted()->create();
    $this->travel(29)->days();
    applicant($this->sms, '+919876500000');
    sendFile('pan_card', pdfFile());
    $fresh = ownApplication('+919876500000');
    $this->travel(2)->days();

    $this->artisan('partners:delete-old-drafts')->assertSuccessful();

    expect(VendorApplication::query()->orderBy('id')->pluck('id')->all())->toEqualCanonicalizing([$sent->id, $fresh->id])
        ->and(kycFiles())->toBe([])
        ->and(VendorApplicationUpload::query()->count())->toBe(0)
        ->and(VendorApplicantSession::query()->count())->toBe(0);
});

it('deletes the files of a draft in the bucket one by one', function (): void {
    $sent = [];
    config(['partners.documents.disk' => 'media', 'filesystems.disks.media' => [
        ...config('filesystems.disks.media'), 'key' => 'key', 'secret' => 'secret', 'bucket' => 'kyc', 'endpoint' => 'https://storage.test',
        // Answers instead of the storage: two files, everything else works.
        'handler' => function (CommandInterface $command) use (&$sent): PromiseInterface {
            $sent[] = trim($command->getName().' '.($command['Key'] ?? ''));

            return Create::promiseFor(new Result(str_starts_with($command->getName(), 'List')
                ? ['Contents' => [['Key' => 'vendor-applications/a1/pan.pdf'], ['Key' => 'vendor-applications/a1/incoming/u1']], 'IsTruncated' => false]
                : []));
        },
    ]]);
    Storage::forgetDisk('media');

    app(DocumentFiles::class)->deleteAllOf('a1');
    Storage::forgetDisk('media');

    // Not DeleteObjects: Oracle does not document the checksum our SDK adds to it.
    expect($sent)->toEqualCanonicalizing(['ListObjectsV2', 'DeleteObject vendor-applications/a1/pan.pdf', 'DeleteObject vendor-applications/a1/incoming/u1']);
});
