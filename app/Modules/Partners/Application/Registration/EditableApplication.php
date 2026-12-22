<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Models\VendorApplication;
use Illuminate\Validation\ValidationException;

/** What the vendor may change, and when. */
final class EditableApplication
{
    /** Takes the row lock that staff decisions take too. Call it in a transaction. */
    public function lock(VendorApplication $application): VendorApplication
    {
        $locked = VendorApplication::query()->lockForUpdate()->findOrFail($application->id);
        $this->check($locked);

        return $locked;
    }

    public function check(VendorApplication $application): void
    {
        if (! $application->isEditable()) {
            throw RegistrationException::notEditable($application->status);
        }
    }

    public function checkDocument(VendorApplication $application, DocumentType $type): void
    {
        $this->check($application);

        if (! in_array($type, $application->requiredDocuments(), true)) {
            throw ValidationException::withMessages(['type' => 'This file is not needed for what you sell.']);
        }

        $item = ChangeItem::forDocument($type);
        if (! in_array($item, $application->openItems(), true)) {
            throw RegistrationException::itemLocked($item);
        }
    }
}
