<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Settings;

use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use App\Modules\Pricing\Domain\Models\SettingChange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\CursorPaginator;

/** Changes of fees, commission or cash on delivery, newest first. Lines of places outside the scope are left out. */
final class ListSettingHistory
{
    public function __construct(private readonly SettingPlaces $places) {}

    /**
     * Changes at places. Give a type for one place only.
     *
     * @return CursorPaginator<int, SettingChange>
     */
    public function ofPlaces(SettingSubject $subject, ?RuleScope $type, ?string $id, int $perPage): CursorPaginator
    {
        $lines = SettingChange::query()->where('subject', $subject);
        if ($type !== null) {
            $lines->where('scope_id', $this->places->find($type, $id)->id);
        } else {
            $ids = array_filter(array_map(fn (SettingPlace $place): ?string => $place->id, $this->places->all()));
            $lines->where(fn (Builder $any) => $any->whereNull('scope_id')->orWhereIn('scope_id', $ids));
        }

        return $this->page($lines, $perPage);
    }

    /** @return CursorPaginator<int, SettingChange> the default and all vendors, or one vendor */
    public function ofCommission(?string $vendorId, int $perPage): CursorPaginator
    {
        return $this->page(SettingChange::query()->where('subject', SettingSubject::Commission)->when($vendorId !== null, fn (Builder $query) => $query->where('scope_id', $vendorId)), $perPage);
    }

    /**
     * @param  Builder<SettingChange>  $lines
     * @return CursorPaginator<int, SettingChange>
     */
    private function page(Builder $lines, int $perPage): CursorPaginator
    {
        return $lines->orderByDesc('changed_at')->orderByDesc('id')->cursorPaginate($perPage)->withQueryString();
    }
}
