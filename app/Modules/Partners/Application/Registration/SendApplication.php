<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Partners\Application\Applications\SubmitApplication;
use App\Modules\Partners\Application\Applications\TellApplicant;
use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\RegistrationStep;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\RequestedChange;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * POST /vendor/v1/partners/application/submit: the first time every step is checked again; "Send again"
 * needs every asked item to be changed. A double click or a second tab gets a 409.
 */
final class SendApplication
{
    public function __construct(
        private readonly EditableApplication $editable,
        private readonly ApplicationProblems $problems,
        private readonly SubmitApplication $submit,
        private readonly TellApplicant $tell,
    ) {}

    public function __invoke(VendorApplication $application, bool $detailsConfirmed, bool $termsAccepted): VendorApplication
    {
        return DB::transaction(function () use ($application, $detailsConfirmed, $termsAccepted): VendorApplication {
            $locked = $this->editable->lock($application);

            if ($locked->status === VendorApplicationStatus::Draft) {
                $this->checkComplete($locked, ChangeItem::cases());
                $this->checkAgreed($detailsConfirmed, $termsAccepted);
                $locked->terms_accepted_at = now();
            } else {
                $this->checkFixed($locked);
                // Only what the vendor can change: a licence that runs out meanwhile must not block them.
                $this->checkComplete($locked, $locked->openItems());
            }

            $locked->fixed_items = [];
            $locked->save();
            $sent = ($this->submit)($locked);
            $this->tell->received($sent);

            return $sent;
        });
    }

    /** @param  list<ChangeItem>  $items */
    private function checkComplete(VendorApplication $application, array $items): void
    {
        $missing = [];
        foreach ($items as $item) {
            foreach ($this->problems->of($application, [$item]) as $field => $message) {
                $missing[] = ['step' => RegistrationStep::of($item)->value, 'item' => $item->value, 'field' => $field, 'message' => $message];
            }
        }

        if ($missing !== []) {
            throw RegistrationException::incomplete($missing);
        }
    }

    private function checkFixed(VendorApplication $application): void
    {
        $required = $application->requiredDocuments();
        $left = array_values(array_filter(
            array_map(fn (RequestedChange $change): ChangeItem => $change->item, $application->requestedChanges()),
            fn (ChangeItem $item): bool => ! in_array($item->value, $application->fixed_items, true)
                // Not needed any more, because the vendor sells other things now.
                && ($item->document() === null || in_array($item->document(), $required, true)),
        ));

        if ($left !== []) {
            throw RegistrationException::notAllFixed($left);
        }
    }

    private function checkAgreed(bool $detailsConfirmed, bool $termsAccepted): void
    {
        $errors = array_filter([
            'details_confirmed' => $detailsConfirmed ? null : 'Tick this to submit.',
            'terms_accepted' => $termsAccepted ? null : 'Tick this to submit.',
        ]);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
