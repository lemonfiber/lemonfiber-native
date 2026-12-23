<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where cross-seeding stands, by the wire's word.
 */
enum WhereCrossSeedingStands: string implements AWordFromTheStack
{
    /** The proof has not held. */
    case Unproven = 'unproven';

    /** Proved, with nothing else to say. */
    case Ready = 'ready';

    /** A pass is running. */
    case Searching = 'searching';

    /** The last pass added a match, seeding from the files on disk. */
    case Seeding = 'seeding';

    /** An indexer failed the last pass. */
    case Degraded = 'degraded';

    /** The last pass ended adding nothing. */
    case NoMatch = 'no-match';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this state, on the cross-seeding screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Unproven, self::Ready, self::Searching, self::Seeding, self::Degraded, self::NoMatch => sprintf('cross_seeding.state.%s', $this->value),
        };
    }
}
