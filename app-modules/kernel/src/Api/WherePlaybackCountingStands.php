<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where counting what is played stands, as the stack answers it.
 */
enum WherePlaybackCountingStands: string implements AWordFromTheStack
{
    /** No media server answers what is played on it. */
    case Unconfigured = 'unconfigured';

    /** The proof has not held. */
    case Verifying = 'verifying';

    /** Sessions are recorded and read back. */
    case Ingesting = 'ingesting';

    /** The backfill has reached the newest play the server reports. */
    case Backfilled = 'backfilled';

    /** The server keeps no playback reporting, so only what was heard is held. */
    case ForwardOnly = 'forward-only';

    /** The media server does not answer; the figures are the last known. */
    case Degraded = 'degraded';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this state, on the playback screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Unconfigured, self::Verifying, self::Ingesting, self::Backfilled, self::ForwardOnly, self::Degraded => sprintf('playback.state.%s', $this->value),
        };
    }
}
