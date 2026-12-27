<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Pricing\Domain\Enums\CouponAction;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponChange;

/** The history line and the audit log entry of one change. Call it inside the transaction of the change, so neither is ever missing. */
final class RecordCouponChange
{
    public function __construct(
        private readonly RecordAudit $audit,
        private readonly CurrentStaffMember $staff,
    ) {}

    /**
     * @param  array<string, mixed>|null  $before  see CouponSnapshot; null = new
     * @param  array<string, mixed>|null  $after  null = deleted
     */
    public function __invoke(CouponAction $action, Coupon $coupon, ?array $before, ?array $after, ?string $note = null): void
    {
        CouponChange::query()->create([
            'coupon_id' => $coupon->id, 'action' => $action, 'before' => $before, 'after' => $after,
            'actor_id' => $this->staff->id(), 'actor_name' => $this->staff->name(), 'note' => $note, 'changed_at' => now(),
        ]);

        // One city or store: its staff may read the entry too.
        $cities = $coupon->places->pluck('city_id')->unique();
        $this->audit->record('pricing', match ($action) {
            CouponAction::Added => 'coupon.created',
            CouponAction::Changed => 'coupon.updated',
            CouponAction::SwitchedOff => 'coupon.switched_off',
            CouponAction::SwitchedOn => 'coupon.switched_on',
            CouponAction::Deleted => 'coupon.deleted',
        }, 'coupon', $coupon->id, $before ?? [], $after ?? [], reason: $note,
            cityId: $cities->count() === 1 ? $cities->first() : null,
            storeId: $coupon->scope_type === RuleScope::Store && $coupon->places->count() === 1 ? $coupon->placeIds()[0] : null);
    }

    /** @return array{updated_by_id: string|null, updated_by_name: string|null} */
    public function by(): array
    {
        return ['updated_by_id' => $this->staff->id(), 'updated_by_name' => $this->staff->name()];
    }
}
