<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether the media server keeps a report of what was played before the recorder heard it.
 */
enum WhetherTheServerKeepsPlays: string implements AWordFromTheStack
{
    case Kept = 'kept';

    /** It does not, so nothing older than the recorder's first wake is held. */
    case NotKept = 'not-kept';

    /** It has not been asked yet. */
    case Unasked = 'unasked';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this answer, on the playback screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Kept, self::NotKept, self::Unasked => sprintf('playback.reporting.%s', $this->value),
        };
    }
}
