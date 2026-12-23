<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether the tunnel came back with the stack, as the check after a start found it.
 *
 * The value is the wire's word.
 */
enum HowTheTunnelCameBack: string implements AWordFromTheStack
{
    /** Its checks passed. */
    case Held = 'held';

    /** A check of it failed. */
    case NotEstablished = 'not-established';

    /** Nothing checked it: the stack runs no tunnel, did not come up, or could not be read. */
    case NotChecked = 'not-checked';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for whether the tunnel came back, on the restart section. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Held, self::NotEstablished, self::NotChecked => sprintf('restarts.tunnel.%s', $this->value),
        };
    }
}
