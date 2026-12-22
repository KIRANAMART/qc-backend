<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Applications;

use App\Modules\Partners\Application\Applications\ApplicationFilters;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListApplicationsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all four. submitted = the "To review" tab.
            'status' => ['sometimes', 'nullable', Rule::in(array_column(VendorApplicationStatus::visibleToStaff(), 'value'))],
            // Part of the shop or legal name, the number (VA-000131), or the full owner mobile.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city_id' => ['sometimes', 'nullable', 'ulid'],
            'delivery_mode' => ['sometimes', 'nullable', Rule::enum(DeliveryMode::class)],
            // By submit date. Default: asc for submitted and changes_requested, else desc.
            'direction' => ['sometimes', 'nullable', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): ApplicationFilters
    {
        $status = $this->validated('status');
        $search = $this->validated('search');
        $cityId = $this->validated('city_id');
        $mode = $this->validated('delivery_mode');
        $direction = $this->validated('direction');

        return new ApplicationFilters(
            status: is_string($status) ? VendorApplicationStatus::from($status) : null,
            search: is_string($search) && trim($search) !== '' ? trim($search) : null,
            // Ids are stored in lower case.
            cityId: is_string($cityId) ? strtolower($cityId) : null,
            deliveryMode: is_string($mode) ? DeliveryMode::from($mode) : null,
            newestFirst: is_string($direction) ? $direction === 'desc' : null,
            perPage: (int) ($this->validated('per_page') ?? 20),
        );
    }
}
