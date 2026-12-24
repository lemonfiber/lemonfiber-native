<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether an automation's proof held against real data, by the wire's word.
 */
enum WhatTheProofSays: string implements AWordFromTheStack
{
    /** The proof held against real data. */
    case Working = 'working';

    /** The proof has not held, or has not run. */
    case Unproven = 'unproven';

    /** The stack could not tell. */
    case Unknown = 'unknown';

    /** A word the stack sends that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this answer, on the automations screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Working, self::Unproven, self::Unknown => sprintf('automations.proof.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
