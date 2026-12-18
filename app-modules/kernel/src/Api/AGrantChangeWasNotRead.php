<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use LogicException;

use function sprintf;

/**
 * A yes to ending or giving a grant with no reading of that change to quote.
 *
 * Refused here, because the yes is the reading's name: without one there is
 * nothing the operator was shown for the yes to stand for.
 */
final class AGrantChangeWasNotRead extends LogicException
{
    /** That change to this grant was agreed to before it was read. */
    public static function before(ChangingAGrant $how, ACredentialGrant $grant): self
    {
        return new self(sprintf('`%s` of `%s` to `%s` was agreed to with no reading of it to quote.', $how->asked(), $grant->credential(), $grant->plugin()->named()));
    }
}
