<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;
use Modules\Kernel\Api\TheWalkthroughSaysNothing;

use function sprintf;

/**
 * The `walkthrough` envelope did not hold what the contract says it holds.
 *
 * A developer reads it, so it is `sprintf` and never translated.
 */
final class WalkthroughIsUnreadable extends InvalidArgumentException
{
    /** A field is absent, or not what the contract says it is. */
    public static function missing(NamesAWireField $field): self
    {
        return new self(sprintf(
            'The walkthrough envelope has no readable `%s`. This answer did not come from a lemonfiber of a version this app can read.',
            $field->value,
        ));
    }
    /** Something the kernel refuses: a sentence it is required to say, left blank. */
    public static function because(TheWalkthroughSaysNothing $why): self
    {
        return new self(sprintf('The walkthrough envelope holds something that cannot be: %s', $why->getMessage()), previous: $why);
    }
}
