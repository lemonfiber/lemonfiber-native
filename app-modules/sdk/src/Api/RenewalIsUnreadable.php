<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;
use Lemonfiber\Sdk\Generated\Kind;

use function sprintf;

/**
 * The `renewed` envelope did not hold what the contract says it holds.
 *
 * A developer reads it, so it is `sprintf` and never translated. Refused rather
 * than salvaged: a renewal the phone cannot read is not one it keeps the grant
 * standing for.
 */
final class RenewalIsUnreadable extends InvalidArgumentException
{
    /** A field is absent or not what the contract says it is. */
    public static function missing(NamesAWireField $field): self
    {
        return new self(sprintf('The %s envelope has no readable `%s`, so it did not come from a lemonfiber this app can read.', Kind::Renewed->value, $field->value));
    }
}
