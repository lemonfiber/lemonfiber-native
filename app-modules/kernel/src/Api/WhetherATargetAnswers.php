<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether a service answered its last scrape, or declares no exporter.
 */
enum WhetherATargetAnswers: string
{
    /** It answered its last scrape. */
    case Up = 'up';

    /** It did not answer its last scrape, or has never been scraped. */
    case Down = 'down';

    /** It declares no exporter, so nothing scrapes it. */
    case Unmonitored = 'unmonitored';

    /** The key for this state, on a target's row. */
    public function saidOnTheScreen(): string
    {
        return sprintf('metrics.target.%s', $this->value);
    }
}
