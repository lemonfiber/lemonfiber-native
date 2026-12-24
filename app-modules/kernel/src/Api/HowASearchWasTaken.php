<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What asking a cross-seed pass came to, by the wire's word.
 */
enum HowASearchWasTaken: string implements AWordFromTheStack
{
    /** A pass started. */
    case Started = 'started';

    /** A pass was already running, so none started. */
    case Busy = 'busy';

    /** The tool did not start one. */
    case Unanswered = 'unanswered';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this answer, on the cross-seeding screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Started, self::Busy, self::Unanswered => sprintf('cross_seeding.searched.%s', $this->value),
        };
    }
}
