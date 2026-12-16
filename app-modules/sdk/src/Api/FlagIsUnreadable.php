<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;
use Lemonfiber\Sdk\Generated\Kind;

use function sprintf;

/**
 * The `subtitle-flag` envelope did not hold what the contract says it holds.
 *
 * A developer reads it, so it is `sprintf` and never translated. Refused rather
 * than salvaged: a flag the phone cannot confirm was taken is not one it tells
 * the member is being acted on.
 */
final class FlagIsUnreadable extends InvalidArgumentException
{
    /** A field is absent or not what the contract says it is. */
    public static function missing(NamesAWireField $field): self
    {
        return new self(sprintf('The %s envelope has no readable `%s`, so it did not come from a lemonfiber this app can read.', Kind::SubtitleFlag->value, $field->value));
    }
}
