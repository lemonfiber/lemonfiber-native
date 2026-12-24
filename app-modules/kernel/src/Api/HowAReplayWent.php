<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * The decision a replayed announce line came to, by the wire's word.
 */
enum HowAReplayWent: string implements AWordFromTheStack
{
    /** One filter caught it. */
    case Caught = 'caught';

    /** No filter caught it. */
    case Uncaught = 'uncaught';

    /** The line could not be read. */
    case Unparsed = 'unparsed';

    /** The watcher cannot decide a line without grabbing it. */
    case Unsupported = 'unsupported';

    /** The watcher did not decide it. */
    case Unanswered = 'unanswered';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this decision, on the announces screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Caught, self::Uncaught, self::Unparsed, self::Unsupported, self::Unanswered => sprintf('announces.replay.%s', $this->value),
        };
    }
}
