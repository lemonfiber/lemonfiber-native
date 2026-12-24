<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What a sync did to one curator, by the wire's word.
 */
enum HowTheSyncWent: string implements AWordFromTheStack
{
    case Written = 'written';
    case Rehearsed = 'rehearsed';
    case Unchanged = 'unchanged';
    case Kept = 'kept';
    case Refused = 'refused';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this outcome, on the quality sync's detail. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Written, self::Rehearsed, self::Unchanged, self::Kept, self::Refused => sprintf('automations.sync.applied.%s', $this->value),
        };
    }
}
