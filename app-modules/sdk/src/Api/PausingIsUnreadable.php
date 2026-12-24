<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;

use function sprintf;

/**
 * A `pausing` envelope did not hold what the contract says one holds.
 *
 * Refused rather than read short: a rehearsal missing its offer is a pause
 * nobody can agree to, and a client missing what it said is one the operator
 * would be told was paused, or was not, on a guess.
 */
final class PausingIsUnreadable extends InvalidArgumentException
{
    /** A field the answer carries is absent, or not what the contract says it is, at the path named. */
    public static function missing(string $where): self
    {
        return new self(sprintf(
            'The pausing envelope has no readable `%s`. This answer did not come from a lemonfiber of a version this app can read.',
            $where,
        ));
    }
}
