<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** How a service a start brought up was seen not to stay up. */
enum HowAServiceFell: string implements AWordFromTheStack
{
    /** It fell again, or went on waiting to be started again. */
    case KeepsRestarting = 'keeps-restarting';

    /** It failed and is not running. */
    case Stopped = 'stopped';

    /** It had not yet stayed up when the wait for it ended, which is neither restarting nor failed. */
    case Undecided = 'undecided';

    /** In a way this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for the line naming the service and saying how. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::KeepsRestarting => 'health.fell.keeps_restarting',
            self::Stopped => 'health.fell.stopped',
            self::Undecided => 'health.fell.undecided',
            self::Something => 'health.fell.something',
        };
    }
}
