<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\RegistrationStep;
use App\Modules\Partners\Domain\Models\VendorApplication;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * PATCH /vendor/v1/partners/application/{step}. "Save and continue" checks the whole step and saves nothing
 * when something is wrong; "Save and exit" keeps what is typed. While staff wait for changes, only the asked
 * details can change.
 */
final class SaveApplicationStep
{
    public function __construct(
        private readonly EditableApplication $editable,
        private readonly ApplicationProblems $problems,
    ) {}

    /** @param  array<string, mixed>  $values  fields of this step; what is left out stays as it is */
    public function __invoke(VendorApplication $application, RegistrationStep $step, array $values, bool $complete): VendorApplication
    {
        return DB::transaction(function () use ($application, $step, $values, $complete): VendorApplication {
            $locked = $this->editable->lock($application);
            $open = $locked->openItems();

            $before = $this->plain($locked, array_keys($values));
            $locked->fill($values);
            $after = $this->plain($locked, array_keys($values));

            foreach ($step->items() as $item) {
                $changed = array_filter($item->fields(), fn (string $field): bool => ($before[$field] ?? null) !== ($after[$field] ?? null));
                if ($changed === []) {
                    continue;
                }
                if (! in_array($item, $open, true)) {
                    throw RegistrationException::itemLocked($item);
                }
                $locked->markFixed($item);
            }

            if ($complete) {
                $mine = array_values(array_filter($step->items(), fn (ChangeItem $item): bool => in_array($item, $open, true)));
                $problems = $this->problems->of($locked, $mine);
                if ($problems !== []) {
                    throw ValidationException::withMessages($problems);
                }
            }

            // Also without a change: "deleted 30 days after the last save" counts from here.
            $locked->updated_at = now();
            $locked->save();

            return $locked;
        });
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed> values that can be compared with ===
     */
    private function plain(VendorApplication $application, array $fields): array
    {
        return array_map(
            fn (mixed $value): mixed => $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value,
            $application->only($fields),
        );
    }
}
