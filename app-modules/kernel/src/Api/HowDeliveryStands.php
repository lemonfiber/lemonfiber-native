<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/** Where delivering alerts stands as a whole on one machine. */
enum HowDeliveryStands: string implements AWordFromTheStack
{
    /** No back-end is set up. */
    case Unconfigured = 'unconfigured';

    /** Every back-end delivers. */
    case Ready = 'ready';

    /** Some back-ends are failing. */
    case Degraded = 'degraded';

    /** Nothing can be delivered. */
    case Unreachable = 'unreachable';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for what this is called on the screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Unconfigured, self::Ready, self::Degraded, self::Unreachable => sprintf('alerts.state.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
