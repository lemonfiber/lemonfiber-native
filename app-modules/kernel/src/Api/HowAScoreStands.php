<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * How a release's total stands against the profile that scores it, by the wire's word.
 */
enum HowAScoreStands: string implements AWordFromTheStack
{
    case BelowMinimum = 'below-minimum';
    case Taken = 'taken';
    case AtCutoff = 'at-cutoff';
    case Unprofiled = 'unprofiled';
    case Unknown = 'unknown';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this standing, where a release's score is explained. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::BelowMinimum, self::Taken, self::AtCutoff, self::Unprofiled, self::Unknown => sprintf('automations.explain.standing.%s', $this->value),
        };
    }

    /** Whether the total was scored by a profile at all. */
    public function wasScored(): bool
    {
        return match ($this) {
            self::BelowMinimum, self::Taken, self::AtCutoff => true,
            self::Unprofiled, self::Unknown => false,
            self::Something => false,
        };
    }

    /** Whether the curator was asked what the release matches, so its formats are known. */
    public function wasMatched(): bool
    {
        return $this !== self::Unknown && $this !== self::Something;
    }
}
