<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What happens to what the household asks for, by the stack's word for it.
 *
 * It decides what an invitation or a change of allowance writes, so one this
 * app has no word for is shown and never agreed to here.
 */
#[DecidesAnAct]
enum HowTheHouseholdAsks: string implements AWordFromTheStack
{
    case Trusted = 'trusted';

    case WithinALimit = 'within-a-limit';

    case EverythingWaits = 'everything-waits';

    /** A policy the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key a choice of it is drawn with. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Trusted, self::WithinALimit, self::EverythingWaits => sprintf('stacks.allowance_change.policy.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
