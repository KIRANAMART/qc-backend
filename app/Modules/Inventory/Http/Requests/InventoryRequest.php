<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Application\Shared\Days;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/** What the requests of this module share: ids, words, pages and days. */
abstract class InventoryRequest extends FormRequest
{
    private const ZONE = 'Asia/Kolkata';

    protected function id(string $field): ?string
    {
        $id = $this->validated($field);

        return is_string($id) && $id !== '' ? strtolower($id) : null;
    }

    /** @return list<string> */
    protected function ids(string $field): array
    {
        return array_values(array_unique(array_map(fn (mixed $id): string => strtolower((string) $id), (array) ($this->validated($field) ?? []))));
    }

    protected function text(string $field): ?string
    {
        $text = trim((string) $this->validated($field));

        return $text === '' ? null : $text;
    }

    protected function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    protected function perPage(int $default = 20): int
    {
        return (int) ($this->validated('per_page') ?? $default);
    }

    protected function packSizeSearch(bool $activeOnly): PackSizeSearch
    {
        return new PackSizeSearch($this->text('search'), $this->id('category_id'), $this->id('brand_id'), $activeOnly);
    }

    /** From the fields "from" and "to", else the last days until today. */
    protected function days(int $default): Days
    {
        $to = $this->day('to') ?? Carbon::now(self::ZONE)->startOfDay();
        $from = $this->day('from') ?? $to->copy()->subDays($default - 1);

        return new Days($from->utc(), $to->copy()->addDay()->utc());
    }

    protected function checkDays(Validator $validator, int $default, int $max): void
    {
        if ($validator->errors()->isEmpty()) {
            $days = $this->days($default);
            if ($days->from->diffInDays($days->until) > $max) {
                $validator->errors()->add('from', "Pick up to {$max} days.");
            }
        }
    }

    private function day(string $field): ?Carbon
    {
        $day = $this->input($field);

        return is_string($day) && $day !== '' ? Carbon::createFromFormat('!Y-m-d', $day, self::ZONE) : null;
    }
}
