<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether the request service has been told about somebody.
 *
 * The account they watch with and the one they ask with live on two services,
 * and the second can be down while the first is not. *Not yet* is neither
 * done nor failed: the next run tells it. *Not tried* is a rehearsal, or a
 * stack with no request service at all, and nothing a later run puts right.
 *
 * Part of what an invitation grants, so a rehearsal naming one this app has
 * no word for is not offered to be sent.
 */
#[DecidesAnAct]
enum WhetherTheyCanAsk: string implements AWordFromTheStack
{
    /** The request service holds an account for them. */
    case Made = 'made';

    /** The request service could not be told yet; the next run tells it. */
    case NotYet = 'not-yet';

    /** Nothing was tried. */
    case NotTried = 'not-tried';

    /** Whether they can ask, in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Made, self::NotYet, self::NotTried => sprintf('stacks.invitation.asking.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
