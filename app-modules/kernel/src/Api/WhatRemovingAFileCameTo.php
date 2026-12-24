<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What asking a curator to remove one file came to.
 */
enum WhatRemovingAFileCameTo: string implements AWordFromTheStack
{
    /** It was removed. */
    case Removed = 'removed';

    /** It was kept: the curator could not be asked, or refused. */
    case Kept = 'kept';

    /** It was gone already, by other means. */
    case AlreadyGone = 'already-gone';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this outcome, on a file of the last apply. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Removed, self::Kept, self::AlreadyGone => sprintf('cleanup.came_to.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
