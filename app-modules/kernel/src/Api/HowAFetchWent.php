<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What one item's fetch came to, by the wire's word.
 */
enum HowAFetchWent: string implements AWordFromTheStack
{
    /** The finder answered: what it placed and what it did not find. */
    case Fetched = 'fetched';

    /** It was a rehearsal, and nothing was fetched. */
    case Rehearsed = 'rehearsed';

    /** The finder did not answer. */
    case Unanswered = 'unanswered';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this outcome, on the subtitle finder's screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Fetched, self::Rehearsed, self::Unanswered => sprintf('subtitles.fetch.%s', $this->value),
        };
    }
}
