<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Adjustments;

use App\Modules\Inventory\Application\Adjustments\NewAdjustment;
use App\Modules\Inventory\Domain\Enums\AdjustmentReason;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Illuminate\Validation\Rule;

final class CreateAdjustmentRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'stock_item_id' => ['required', 'ulid'],
            // Of this stock item (KAN-501). Default: pieces go out of the batches that end first, and come into the one without a date.
            'batch_id' => ['sometimes', 'nullable', 'ulid'],
            // damaged, expired and missing take pieces out, found adds them. correction = a typing mistake, both ways.
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            // Pieces, always above 0.
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('inventory.adjustments.max_pieces')],
            // Only for a correction.
            'direction' => ['required_if:reason,correction', 'nullable', 'in:add,take_out'],
            // Needed for a correction, 5 letters or more.
            'note' => ['required_if:reason,correction', 'nullable', 'string', 'min:5', 'max:200'],
            // on_hand as the screen showed it.
            'seen_on_hand' => ['required', 'integer', 'min:0'],
            // Made up by the screen when the panel opens. The same key again is the same adjustment, so a second tap changes nothing.
            'idempotency_key' => ['required', 'string', 'min:16', 'max:64'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.*' => 'Say in a few words what was wrong, 5 to 200 letters.', 'direction.*' => 'Choose if pieces are added or taken out.'];
    }

    public function adjustment(): NewAdjustment
    {
        $reason = AdjustmentReason::from((string) $this->validated('reason'));
        $adds = $reason === AdjustmentReason::Found || ($reason === AdjustmentReason::Correction && $this->validated('direction') === 'add');
        $pieces = (int) $this->validated('quantity');

        return new NewAdjustment((string) $this->id('stock_item_id'), $reason, $adds ? $pieces : -$pieces, $this->text('note'),
            (int) $this->validated('seen_on_hand'), (string) $this->validated('idempotency_key'), $this->id('batch_id'));
    }
}
