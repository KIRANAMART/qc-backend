<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\ProductRequests;

use App\Modules\Catalog\Domain\Enums\ProductRequestRejectReason;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Validation\Rule;

final class RejectProductRequestRequest extends CatalogChangeRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::enum(ProductRequestRejectReason::class)],
            // The vendor reads it. Required with the reason "other".
            'message' => ['nullable', 'required_if:reason,other', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.*' => 'Pick a reason.',
            'message.required_if' => 'Tell the vendor why.',
            'message.*' => 'Enter up to 300 letters.',
        ];
    }

    public function reason(): ProductRequestRejectReason
    {
        return ProductRequestRejectReason::from((string) $this->validated('reason'));
    }

    public function vendorMessage(): ?string
    {
        $message = trim((string) $this->validated('message'));

        return $message === '' ? null : $message;
    }
}
