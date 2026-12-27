<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Settings;

use App\Http\Api\ProblemException;
use App\Modules\Pricing\Domain\Settings\Percent;

/** Business rule errors of fees, commission and cash on delivery (docs/fees-and-commission.md). */
final class SettingException extends ProblemException
{
    public static function changedByOthers(?string $name): self
    {
        return new self(409, 'SETTING_VERSION_CONFLICT', ($name ?? 'Someone else').' changed this a moment ago. Nothing was saved. Load the new values and try again.', extensions: ['changed_by' => $name]);
    }

    public static function rateExists(string $vendor, int $bps): self
    {
        return new self(409, 'COMMISSION_RATE_EXISTS', "{$vendor} already has its own rate of ".Percent::text($bps).'. Change that one.', extensions: ['percent' => $bps / 100]);
    }

    public static function noWayToPay(): self
    {
        return new self(409, 'COD_NEEDS_ONLINE_PAYMENT', 'Online payment is not live yet. Without cash nobody could order there. Switch on online payment first.');
    }
}
