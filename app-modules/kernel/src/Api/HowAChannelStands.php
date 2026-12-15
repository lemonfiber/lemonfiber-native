<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether an announce channel is connected, by the wire's word.
 */
enum HowAChannelStands: string
{
    /** It is connected. */
    case Connected = 'connected';

    /** It is not, and so it watches nothing. */
    case Disconnected = 'disconnected';

    /** The key for this state, on the announces screen. */
    public function saidOnTheScreen(): string
    {
        return sprintf('announces.channel.%s', $this->value);
    }
}
