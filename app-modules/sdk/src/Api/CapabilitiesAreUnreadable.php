<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use InvalidArgumentException;

use function sprintf;

/**
 * The `capabilities` envelope did not hold what the contract says it holds.
 *
 * The refusal {@see RosterIsUnreadable} is, for what a stack declares it can
 * do. A developer reads it, so it is `sprintf` and never translated.
 */
final class CapabilitiesAreUnreadable extends InvalidArgumentException
{
    public static function missing(NamesAWireField $field): self
    {
        return new self(sprintf(
            'The capabilities envelope has no `%s`, or it is not what the contract says it is. This answer did not come from a lemonfiber of a version this app can read.',
            $field->value,
        ));
    }

    /** One path was said to be in a state that is not a word. */
    public static function state(string $path): self
    {
        return new self(sprintf(
            'The capabilities envelope says %s is in a state that is not a word. It is refused rather than guessed at: a button drawn from nothing anybody can read is a guess about whether it works.',
            $path,
        ));
    }
}
