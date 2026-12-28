<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Batches;

use App\Modules\Inventory\Application\Batches\BatchCorrection;
use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class CorrectBatchRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Best before, as it is on the pack. Not before the day the goods came.
            'expires_on' => ['required', 'date_format:Y-m-d'],
            // Default: as it is.
            'batch_number' => ['sometimes', 'nullable', 'string', 'max:40'],
            // Only so many pieces have this date: they become a batch of their own. Default: all.
            'pieces' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1000000'],
            // For the audit log, 5 letters or more.
            'reason' => ['required', 'string', 'min:5', 'max:200'],
            // As the screen loaded it.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['reason.*' => 'Say why, 5 to 200 letters.'];
    }

    public function correction(): BatchCorrection
    {
        $pieces = $this->validated('pieces');

        return new BatchCorrection($pieces === null ? null : (int) $pieces, $this->text('batch_number'), (string) $this->validated('expires_on'), (string) $this->text('reason'), (int) $this->validated('version'));
    }
}
