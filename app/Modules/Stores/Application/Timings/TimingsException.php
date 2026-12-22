<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Http\Api\ProblemException;

/** Business rule errors of opening hours and holiday closures (problem+json codes, doc 07). */
final class TimingsException extends ProblemException
{
    public static function hoursChangedByOthers(): self
    {
        return new self(409, 'TIMINGS_VERSION_CONFLICT', 'These hours were updated by someone else. Reload them and try again.');
    }

    public static function closureChangedByOthers(): self
    {
        return new self(409, 'CLOSURE_VERSION_CONFLICT', 'This closure was updated by someone else. Reload it and try again.');
    }

    public static function closureIsOver(): self
    {
        return new self(409, 'CLOSURE_IS_OVER', 'This closure is over, so it can no longer change.');
    }

    public static function tooManyClosures(int $limit): self
    {
        return new self(409, 'CLOSURE_LIMIT_REACHED', "A store can have {$limit} planned closures. Remove one to add another.");
    }
}
