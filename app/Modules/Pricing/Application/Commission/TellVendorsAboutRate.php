<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Commission;

use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Pricing\Domain\Settings\Percent;
use App\Modules\Pricing\Infrastructure\Jobs\TellVendorAboutRate;
use App\Modules\Pricing\Infrastructure\Notifications\CommissionChanged;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

/** SMS and email to the owners after the commit, in the background: a new default can touch every vendor. Never with the note. */
final class TellVendorsAboutRate
{
    public function __construct(
        private readonly SmsSender $sms,
        private readonly FindsVendorPeople $people,
    ) {}

    /** @param  list<string>  $vendorIds */
    public function changed(array $vendorIds, int $oldBps, int $newBps): void
    {
        if ($vendorIds === [] || $oldBps === $newBps) {
            return;
        }
        $jobs = array_map(fn (string $id): TellVendorAboutRate => new TellVendorAboutRate($id, $oldBps, $newBps, now()->toIso8601String()), $vendorIds);
        // The rate is saved, also when the queue is not there.
        DB::afterCommit(fn () => rescue(fn () => Queue::bulk($jobs, '', 'default')));
    }

    public function send(string $vendorId, int $oldBps, int $newBps, Carbon $changedAt): void
    {
        $owner = $this->people->ownerOf($vendorId);
        if ($owner === null) {
            return;
        }
        [$old, $new, $from] = [Percent::text($oldBps), Percent::text($newBps), $changedAt->copy()->setTimezone('Asia/Kolkata')->format('j M Y, H:i')];
        // An SMS that fails must not stop the email.
        rescue(fn () => $this->sms->send($owner->phone, "KiranaMart: your commission changes from {$old} to {$new} for orders placed from {$from}. Older orders keep {$old}."));
        if ($owner->email !== null) {
            Notification::route('mail', $owner->email)->notify(new CommissionChanged($old, $new, $from));
        }
    }
}
