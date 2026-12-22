<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Partners\Application\Documents\FinishDocumentUpload;
use App\Modules\Partners\Http\CurrentApplicant;
use App\Modules\Partners\Http\Resources\OwnApplicationDocumentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * @tags Vendor registration
 */
final class FinishDocumentUploadController
{
    /**
     * Finish an upload.
     *
     * Checks the size and what is really inside the file, then it replaces the old one. 400 DOCUMENT_TOO_LARGE,
     * DOCUMENT_TYPE_NOT_ALLOWED or DOCUMENT_LOCKED (a PDF with a password): the file is deleted, ask for a new
     * link. 409 DOCUMENT_NOT_UPLOADED when nothing arrived.
     */
    public function __invoke(string $upload, CurrentApplicant $applicant, FinishDocumentUpload $finish): JsonResponse
    {
        return (new OwnApplicationDocumentResource($finish($applicant->application(), Str::lower($upload))))->response()->setStatusCode(201);
    }
}
