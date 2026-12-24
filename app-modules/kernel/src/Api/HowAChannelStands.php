<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether an announce channel is connected, by the wire's word.
 */
enum HowAChannelStands: string implements AWordFromTheStack
{
    /** It is connected. */
    case Connected = 'connected';

    /** It is not, and so it watches nothing. */
    case Disconnected = 'disconnected';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this state, on the announces screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Connected, self::Disconnected => sprintf('announces.channel.%s', $this->value),
        };
    }
}
