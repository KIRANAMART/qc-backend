<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Support\Phone\IndianMobile;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/partners/applications: no drafts, and only the cities in the staff member's scope. */
final class ListApplications
{
    public function __construct(
        private readonly CurrentStaffScope $scope,
        private readonly FindsCities $cities,
    ) {}

    public function __invoke(ApplicationFilters $filters): ApplicationPage
    {
        $direction = $filters->descending() ? 'desc' : 'asc';

        $page = $this->inScope()
            ->with('documents')
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->cityId !== null, fn (Builder $query) => $query->where('city_id', $filters->cityId))
            ->when($filters->deliveryMode !== null, fn (Builder $query) => $query->where('delivery_mode', $filters->deliveryMode))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, (string) $filters->search)))
            ->orderBy('submitted_at', $direction)
            ->orderBy('id', $direction)
            ->paginate($filters->perPage)
            ->withQueryString();

        /** @var list<VendorApplication> $applications */
        $applications = array_values($page->items());
        $cities = $this->cities->byIds(array_map(fn (VendorApplication $application): string => (string) $application->city_id, $applications));

        return new ApplicationPage(
            $page->setCollection(collect($applications)->map(fn (VendorApplication $application): ApplicationRow => new ApplicationRow(
                $application,
                $cities[(string) $application->city_id] ?? null,
            ))),
            $this->statusCounts(),
        );
    }

    /** @return Builder<VendorApplication> */
    private function inScope(): Builder
    {
        $cityIds = $this->scope->cityIds();

        return VendorApplication::query()
            ->visibleToStaff()
            ->when($cityIds !== null, fn (Builder $query) => $query->whereIn('city_id', $cityIds));
    }

    /**
     * Part of the shop or legal name, the application number (VA-000131 or 131), or the full owner mobile.
     *
     * @param  Builder<VendorApplication>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $term = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';
        $query->whereRaw('lower(shop_name) like ?', [$term])->orWhereRaw('lower(legal_name) like ?', [$term]);

        if (preg_match('/\A(?:va-?)?0*(\d{1,9})\z/i', $search, $number) === 1) {
            $query->orWhere('number', (int) $number[1]);
        }

        $phone = IndianMobile::normalise($search);
        if ($phone !== null) {
            $query->orWhere('owner_phone', $phone);
        }
    }

    /**
     * For the tabs: everything in scope, whatever the search and filters are.
     *
     * @return array{submitted: int, changes_requested: int, approved: int, rejected: int, all: int}
     */
    private function statusCounts(): array
    {
        $counts = $this->inScope()->toBase()->selectRaw('status, count(*) as applications')->groupBy('status')->pluck('applications', 'status');
        $of = fn (VendorApplicationStatus $status): int => (int) $counts->get($status->value, 0);

        return [
            'submitted' => $of(VendorApplicationStatus::Submitted),
            'changes_requested' => $of(VendorApplicationStatus::ChangesRequested),
            'approved' => $of(VendorApplicationStatus::Approved),
            'rejected' => $of(VendorApplicationStatus::Rejected),
            'all' => (int) $counts->sum(),
        ];
    }
}
