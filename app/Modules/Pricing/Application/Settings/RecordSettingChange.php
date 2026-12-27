<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Settings;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Pricing\Domain\Enums\SettingAction;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use App\Modules\Pricing\Domain\Models\SettingChange;
use Illuminate\Database\Eloquent\Model;

/**
 * The history line, the audit log entry and the clearing of the cache of one change. Call it inside the transaction of the
 * change, so none of them is ever missing.
 */
final class RecordSettingChange
{
    public function __construct(
        private readonly RecordAudit $audit,
        private readonly CurrentStaffMember $staff,
        private readonly SettingsCache $cache,
    ) {}

    /**
     * @param  'all'|'city'|'store'|'vendor'  $scopeType
     * @param  array<string, mixed>  $before  what counted there until now
     * @param  array<string, mixed>  $after  what counts there from now on
     * @param  Model  $row  the changed or deleted row
     */
    public function __invoke(SettingSubject $subject, SettingAction $action, string $scopeType, ?string $scopeId, ?string $cityId, array $before, array $after, ?string $note, Model $row): void
    {
        SettingChange::query()->create([
            'subject' => $subject, 'action' => $action, 'scope_type' => $scopeType, 'scope_id' => $scopeId, 'city_id' => $cityId, 'before' => $before, 'after' => $after,
            'actor_id' => $this->staff->id(), 'actor_name' => $this->staff->name(), 'note' => $note, 'changed_at' => now(),
        ]);

        [$entity, $name] = match ($subject) {
            SettingSubject::Delivery => ['fee_config', 'delivery_fee'],
            SettingSubject::Charges => ['fee_config', 'charges'],
            SettingSubject::Commission => ['commission_rate', 'commission'],
            SettingSubject::Cod => ['cod_setting', 'cod'],
        };
        $place = ['scope_type' => $scopeType, 'scope_id' => $scopeId];
        $this->audit->record('pricing', $name.match ($action) {
            SettingAction::Added => '.created', SettingAction::Changed => '.updated', SettingAction::Removed => '.deleted',
        }, $entity, (string) $row->getKey(),
            before: match ($action) {
                SettingAction::Added => [], SettingAction::Changed => $before, SettingAction::Removed => [...$place, ...$before],
            },
            after: match ($action) {
                SettingAction::Added => [...$place, ...$after], SettingAction::Changed => $after, SettingAction::Removed => [],
            },
            reason: $note, cityId: $cityId, storeId: $scopeType === 'store' ? $scopeId : null);

        $this->cache->clearAfterCommit();
    }

    /** One more than the number of changes so far, so a setting that was removed and added again never has an old version number. */
    public function nextVersion(SettingSubject $subject, ?string $scopeId): int
    {
        return 1 + SettingChange::query()->where('subject', $subject)->where('scope_id', $scopeId)->count();
    }

    /** @return array{updated_by_id: string|null, updated_by_name: string|null} */
    public function by(): array
    {
        return ['updated_by_id' => $this->staff->id(), 'updated_by_name' => $this->staff->name()];
    }
}
