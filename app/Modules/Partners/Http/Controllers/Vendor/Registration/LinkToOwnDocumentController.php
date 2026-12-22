<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Partners\Application\Documents\LinkToDocument;
use App\Modules\Partners\Http\CurrentApplicant;
use App\Modules\Partners\Http\Resources\ViewLinkResource;
use Illuminate\Support\Str;

/**
 * @tags Vendor registration
 */
final class LinkToOwnDocumentController
{
    /**
     * Get a link to view an own file.
     *
     * Works for 5 minutes. 404 for a file of another application, and for a file that was replaced.
     */
    public function __invoke(string $document, CurrentApplicant $applicant, LinkToDocument $link): ViewLinkResource
    {
        return new ViewLinkResource($link($applicant->application()->documents()->findOrFail(Str::lower($document))));
    }
}
