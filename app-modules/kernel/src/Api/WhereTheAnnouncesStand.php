<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where announce-driven grabbing stands, by the wire's word.
 */
enum WhereTheAnnouncesStand: string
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

    /** The key for this state, on the announces screen. */
    public function saidOnTheScreen(): string
    {
        return sprintf('announces.state.%s', $this->value);
    }
}
