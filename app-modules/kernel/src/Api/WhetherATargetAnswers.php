<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether a service answered its last scrape, or declares no exporter.
 */
enum WhetherATargetAnswers: string implements AWordFromTheStack
{
    /** It answered its last scrape. */
    case Up = 'up';

    /** It did not answer its last scrape, or has never been scraped. */
    case Down = 'down';

    /** It declares no exporter, so nothing scrapes it. */
    case Unmonitored = 'unmonitored';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this state, on a target's row. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Up, self::Down, self::Unmonitored => sprintf('metrics.target.%s', $this->value),
        };
    }
}
