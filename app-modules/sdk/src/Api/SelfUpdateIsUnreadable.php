<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;

use function sprintf;

/**
 * The `self-update` envelope did not hold what the contract says it holds.
 *
 * A developer reads it, so it is `sprintf` and never translated. A reading that
 * could not be read is refused rather than defaulted, because the default for a
 * missing standing is *current*.
 */
final class SelfUpdateIsUnreadable extends InvalidArgumentException
{
    /** A field is absent, blank, or not what the contract says it is. */
    public static function missing(NamesAWireField $field): self
    {
        return new self(sprintf(
            'The self-update envelope has no readable `%s`. This answer did not come from a lemonfiber of a version this app can read.',
            $field->value,
        ));
    }
}
