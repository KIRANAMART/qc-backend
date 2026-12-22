<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Applications;

use App\Modules\Partners\Application\Applications\ListApplications;
use App\Modules\Partners\Http\Requests\Admin\Applications\ListApplicationsRequest;
use App\Modules\Partners\Http\Resources\VendorApplicationListItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Vendor applications
 */
final class ListApplicationsController
{
    /**
     * List vendor applications.
     *
     * Everything except drafts, only cities inside your scope. Oldest first for submitted and
     * changes_requested, else newest first; 20 per page (max 100). meta.status_counts is for the tabs: all
     * applications in your scope, whatever the search and filters are. Needs permission
     * partners.onboarding.view.
     */
    public function __invoke(ListApplicationsRequest $request, ListApplications $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return VendorApplicationListItemResource::collection($page->rows)
            ->additional(['meta' => ['status_counts' => $page->statusCounts]]);
    }
}
