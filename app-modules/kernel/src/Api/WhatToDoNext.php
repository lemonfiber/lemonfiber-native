<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/** One thing a finished walkthrough hands the operator on to. */
enum WhatToDoNext: string implements AWordFromTheStack
{
    /** Add more content, now that the shape of it is understood. */
    case MoreContent = 'more-content';

    /** Let the rest of the household ask for things themselves. */
    case Household = 'household';

    /** Watch it somewhere other than the machine it runs on. */
    case ClientApps = 'client-apps';

    /** Something to do next, in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for the sentence drawn for it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::MoreContent, self::Household, self::ClientApps => sprintf('health.walkthrough.next.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
