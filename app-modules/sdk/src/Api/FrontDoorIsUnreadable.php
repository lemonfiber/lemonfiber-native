<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;

use function sprintf;

/**
 * The `front-door` envelope did not hold what the contract says it holds.
 *
 * A developer reads it, so it is `sprintf` and never translated. Refused rather
 * than salvaged: a standing read as the nearest one could call a door nobody
 * can reach an established one, and an operator would send somebody there.
 */
final class FrontDoorIsUnreadable extends InvalidArgumentException
{
    /** A field of the envelope itself is absent, blank, or not what the contract says it is. */
    public static function missing(NamesAWireField $field): self
    {
        return new self(sprintf(
            'The front-door envelope has no readable `%s`. This answer did not come from a lemonfiber of a version this app can read.',
            $field->value,
        ));
    }

    /** A field under another is absent, blank, or not what the contract says it is. */
    public static function under(NamesAWireField $parent, NamesAWireField $field): self
    {
        return new self(sprintf(
            'The front-door envelope has no readable `%s`.',
            $field->under($parent),
        ));
    }

    /** One service beside the door is not one, or does not say what it owes. */
    public static function beside(NamesAWireField $field, int $position): self
    {
        return new self(sprintf(
            'Entry %d of `beside` in the front-door envelope has no readable `%s`. It is refused rather than dropped: a list one row short hides a service the household can reach.',
            $position,
            $field->value,
        ));
    }
}
