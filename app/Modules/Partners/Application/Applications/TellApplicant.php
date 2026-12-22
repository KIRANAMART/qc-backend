<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Domain\Enums\RejectReason;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\RequestedChange;
use App\Modules\Partners\Infrastructure\Notifications\VendorApplicationMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * SMS and email to the owner about a decision, sent after the commit. They link to the status page and leave
 * out what staff typed: that could hold a tax or bank number. "Approved" is sent by CreatesVendorOwner,
 * together with the set-password link.
 */
final class TellApplicant
{
    public function __construct(private readonly SmsSender $sms) {}

    /** @param  non-empty-list<RequestedChange>  $changes */
    public function changesRequested(VendorApplication $application, array $changes): void
    {
        $count = count($changes);
        $what = $count === 1 ? '1 thing' : "{$count} things";

        $this->send($application,
            "KiranaMart: please fix {$what} in your application {$application->displayNumber()}: {$this->url()}",
            new VendorApplicationMail(
                subject: "Please fix {$what} in your KiranaMart application",
                lines: [
                    "We checked your application {$application->displayNumber()} and need a change:",
                    ...array_map(fn (RequestedChange $change): string => "- {$change->item->label()}: {$change->reason->label()}", $changes),
                    'Everything else can stay as it is.',
                ],
                button: 'Fix and send again',
                url: $this->url(),
            ));
    }

    public function rejected(VendorApplication $application, RejectReason $reason): void
    {
        $this->send($application,
            "KiranaMart: we could not approve your application {$application->displayNumber()}. See why: {$this->url()}",
            new VendorApplicationMail(
                subject: 'We could not approve your KiranaMart application',
                lines: [
                    "We checked your application {$application->displayNumber()} and could not approve it.",
                    "Reason: {$reason->label()}.",
                    'You can start a new application with correct details.',
                ],
                button: 'See your application',
                url: $this->url(),
            ));
    }

    private function send(VendorApplication $application, string $text, VendorApplicationMail $mail): void
    {
        DB::afterCommit(function () use ($application, $text, $mail): void {
            $this->sms->send($application->owner_phone, $text);

            if ($application->owner_email !== null) {
                Notification::route('mail', $application->owner_email)->notify($mail);
            }
        });
    }

    private function url(): string
    {
        return (string) config('partners.application_url');
    }
}
