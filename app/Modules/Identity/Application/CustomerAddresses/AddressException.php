<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Http\Api\ProblemException;

/** Business rule errors of the address book (problem+json codes, doc 07). */
final class AddressException extends ProblemException
{
    public static function limitReached(int $limit): self
    {
        return new self(409, 'ADDRESS_LIMIT_REACHED', "You have {$limit} saved addresses, the most we can keep. Delete one to add another.");
    }
}
