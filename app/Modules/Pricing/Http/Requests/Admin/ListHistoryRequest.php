<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin;

use App\Modules\Pricing\Application\History\HistoryFilters;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Http\Requests\PricingRequest;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ListHistoryRequest extends PricingRequest
{
    private const ZONE = 'Asia/Kolkata';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Our own stores, or vendors. Default: stores.
            'of' => ['sometimes', 'in:stores,vendors'],
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            'city_id' => ['sometimes', 'nullable', 'ulid'],
            'vendor_id' => ['sometimes', 'nullable', 'ulid'],
            // One product of a vendor at one location.
            'listing_id' => ['sometimes', 'nullable', 'ulid'],
            'pack_size_id' => ['sometimes', 'nullable', 'ulid'],
            // Name, SKU or barcode of a product, also hidden ones.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'source' => ['sometimes', 'nullable', Rule::enum(PriceSource::class)],
            // First and last day, Indian time. Default: the last 7 days. Up to 90 days, or any for one product in one place.
            'from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            // From meta.next_cursor.
            'cursor' => ['sometimes', 'nullable', 'string', 'max:500'],
            // Default: 50.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $filters = $this->filters();
            $days = (int) config('pricing.history.max_days');
            if (! $this->isOneItem($filters) && $filters->from->diffInDays($filters->until) > $days) {
                $validator->errors()->add('from', "Pick up to {$days} days.");
            }
        }];
    }

    public function filters(): HistoryFilters
    {
        $to = $this->day('to') ?? Carbon::now(self::ZONE)->startOfDay();

        return new HistoryFilters(
            of: $this->input('of') === 'vendors' ? 'vendors' : 'stores',
            from: ($this->day('from') ?? $to->copy()->subDays(6))->utc(),
            until: $to->copy()->addDay()->utc(),
            storeId: $this->lower('store_id'),
            cityId: $this->lower('city_id'),
            vendorId: $this->lower('vendor_id'),
            listingId: $this->lower('listing_id'),
            packSizeId: $this->lower('pack_size_id'),
            words: trim((string) $this->input('search')) === '' ? null : trim((string) $this->input('search')),
            source: PriceSource::tryFrom((string) $this->input('source')),
            perPage: $this->integer('per_page', 50),
        );
    }

    /** One product in one store, or one listing. */
    public function isOneItem(HistoryFilters $filters): bool
    {
        return $filters->of === 'stores' ? $filters->storeId !== null && $filters->packSizeId !== null : $filters->listingId !== null;
    }

    private function day(string $field): ?Carbon
    {
        $day = $this->input($field);

        return is_string($day) && $day !== '' ? Carbon::createFromFormat('!Y-m-d', $day, self::ZONE) : null;
    }

    private function lower(string $field): ?string
    {
        $id = $this->input($field);

        return is_string($id) && $id !== '' ? strtolower($id) : null;
    }
}
