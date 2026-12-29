<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Whether a command this machine keeps running does its work on time, as the stack tells it. */
enum HowItWakes: string implements AWordFromTheStack
{
    /** It did its work, or started, no longer ago than it should. */
    case OnTime = 'on-time';

    /** This machine has been awake for longer than that since either. */
    case Late = 'late';

    /** It cannot be told. */
    case Unknown = 'unknown';

    /** A state the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for it. A word this app has no word for is said as not known, and never as on time. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::OnTime => 'stacks.wakes.on-time',
            self::Late => 'stacks.wakes.late',
            self::Unknown, self::Something => 'stacks.wakes.unknown',
        };
    }
}
