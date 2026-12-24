<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use InvalidArgumentException;

use function sprintf;

/**
 * An act about to be asked with a word this app has no word for.
 *
 * Such a word is only ever read from the stack; an act it would decide is not
 * offered, so one carrying it is refused before anything is sent.
 */
final class NotAWordToSend extends InvalidArgumentException
{
    /** What the word would have said. */
    public static function for(string $what): self
    {
        return new self(sprintf('A %s this app has no word for was about to be asked for, and nothing is asked in a word this app cannot name.', $what));
    }
}
