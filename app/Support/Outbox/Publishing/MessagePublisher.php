<?php

declare(strict_types=1);

namespace App\Support\Outbox\Publishing;

use App\Support\Outbox\OutboxMessage;

/** Sends one outbox message to the message broker. Throws when the broker did not accept it. */
interface MessagePublisher
{
    public function publish(OutboxMessage $message): void;
}
