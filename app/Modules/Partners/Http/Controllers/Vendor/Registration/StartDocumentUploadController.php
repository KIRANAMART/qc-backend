<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Partners\Application\Documents\StartDocumentUpload;
use App\Modules\Partners\Http\CurrentApplicant;
use App\Modules\Partners\Http\Requests\Vendor\Registration\StartDocumentUploadRequest;
use App\Modules\Partners\Http\Resources\UploadLinkResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Vendor registration
 */
final class StartDocumentUploadController
{
    /**
     * Get a link to upload a file.
     *
     * PDF, JPG or PNG, up to 5 MB, one file per document. Then PUT the file to the url and call
     * uploads/{upload}/complete. The link works for 5 minutes; after that ask for a new one.
     */
    public function __invoke(StartDocumentUploadRequest $request, CurrentApplicant $applicant, StartDocumentUpload $start): JsonResponse
    {
        $link = $start($applicant->application(), $request->documentType(), (string) $request->validated('file_name'), (string) $request->validated('content_type'));

        return (new UploadLinkResource($link))->response()->setStatusCode(201);
    }
}
