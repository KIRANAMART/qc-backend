<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\RegistrationStep;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Stores\Contracts\Cities\CitySummary;

/** What the vendor sees of their own application. */
final readonly class RegistrationDetail
{
    /**
     * @param  list<RegistrationStep>  $completeSteps
     * @param  list<ChangeItem>  $openItems
     */
    public function __construct(
        public VendorApplication $application,
        public ?CitySummary $city,
        public array $completeSteps,
        public array $openItems,
    ) {}

    /** Where to go on. "review" when every step is complete; null when it is not a draft. */
    public function nextStep(): ?string
    {
        if (! $this->application->status->isDraft()) {
            return null;
        }

        foreach (RegistrationStep::cases() as $step) {
            if (! in_array($step, $this->completeSteps, true)) {
                return $step->value;
            }
        }

        return 'review';
    }
}
