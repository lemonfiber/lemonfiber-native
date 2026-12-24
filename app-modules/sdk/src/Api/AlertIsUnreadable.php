<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;

use function sprintf;

/**
 * An `alert` event on the stream that this app cannot read.
 *
 * Refused where a field it needs is missing; a word in it this app has no
 * word for is read as such.
 */
final class AlertIsUnreadable extends InvalidArgumentException
{
    /** A field it needs is missing or blank. */
    public static function missing(string $where): self
    {
        return new self(sprintf(
            'An alert on the stream has no readable `%s`. This answer did not come from a lemonfiber of a version this app can read.',
            $where,
        ));
    }


}
