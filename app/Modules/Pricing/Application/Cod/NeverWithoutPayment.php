<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Cod;

use App\Modules\Payments\Contracts\ChecksOnlinePayments;
use App\Modules\Pricing\Application\Settings\SettingException;

/** Cash goes off only where customers can pay online, else nobody could order. */
final class NeverWithoutPayment
{
    public function __construct(private readonly ChecksOnlinePayments $online) {}

    /** @param  string|null  $cityId  null = the default, so every city that has or gets no own setting */
    public function check(bool $wasOn, bool $isOn, ?string $cityId): void
    {
        if ($wasOn && ! $isOn && ! $this->online->areLive($cityId)) {
            throw SettingException::noWayToPay();
        }
    }
}
