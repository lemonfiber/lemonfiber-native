<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What asking a cross-seed pass came to, by the wire's word.
 */
enum HowASearchWasTaken: string
{
    /** A pass started. */
    case Started = 'started';

    /** A pass was already running, so none started. */
    case Busy = 'busy';

    /** The tool did not start one. */
    case Unanswered = 'unanswered';

    /** The key for this answer, on the cross-seeding screen. */
    public function saidOnTheScreen(): string
    {
        return sprintf('cross_seeding.searched.%s', $this->value);
    }
}
