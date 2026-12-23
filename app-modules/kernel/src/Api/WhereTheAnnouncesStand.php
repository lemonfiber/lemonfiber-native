<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where announce-driven grabbing stands, by the wire's word.
 */
enum WhereTheAnnouncesStand: string implements AWordFromTheStack
{
    /** The proof has not held. */
    case Unproven = 'unproven';

    /** Proved, and no channel delivered a line in the last hour. */
    case Ready = 'ready';

    /** Proved, and a channel delivered a line in the last hour. */
    case Watching = 'watching';

    /** A filter holds at its cap. */
    case Holding = 'holding';

    /** A channel is disconnected, or a destination refuses its credential. */
    case Degraded = 'degraded';

    /** No channel is connected. */
    case Disconnected = 'disconnected';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this state, on the announces screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Unproven, self::Ready, self::Watching, self::Holding, self::Degraded, self::Disconnected => sprintf('announces.state.%s', $this->value),
        };
    }
}
