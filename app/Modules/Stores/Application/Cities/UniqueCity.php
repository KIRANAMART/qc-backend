<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Stores\Domain\Models\City;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/** A city name is unique inside its state (ignoring case) and a code is unique everywhere. */
final class UniqueCity
{
    /** @return array<string, string> field => message, empty when both are free */
    public function errors(CityData $data, ?string $ignoreId = null): array
    {
        $others = City::query()->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId));

        $sameName = (clone $others)->where('state', $data->state)->whereRaw('lower(name) = lower(?)', [$data->name])->first();
        $sameCode = (clone $others)->where('code', $data->code)->first();

        return array_filter([
            'name' => $sameName === null ? null : "{$sameName->name}, {$sameName->state->value} already exists.",
            'code' => $sameCode === null ? null : "Code {$sameCode->code} is used by {$sameCode->name}.",
        ]);
    }

    /**
     * Runs the write. The errors are checked first; when two people save the same city at the same
     * moment, the unique index stops the second one and they get the same field message.
     *
     * @param  callable(): City  $write
     */
    public function guard(CityData $data, ?string $ignoreId, callable $write): City
    {
        $this->check($data, $ignoreId);

        try {
            return $write();
        } catch (UniqueConstraintViolationException $e) {
            $this->check($data, $ignoreId);

            throw $e;
        }
    }

    private function check(CityData $data, ?string $ignoreId): void
    {
        $errors = $this->errors($data, $ignoreId);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
