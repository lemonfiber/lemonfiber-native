<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Which score limit of a quality profile a sync changes, by the wire's word.
 */
enum WhichLimit: string implements AWordFromTheStack
{
    case Minimum = 'minimum';
    case Cutoff = 'cutoff';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this limit, on the quality sync's detail. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Minimum, self::Cutoff => sprintf('automations.sync.limit.%s', $this->value),
        };
    }
}
