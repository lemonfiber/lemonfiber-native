<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What happens when a declared monthly cap is reached.
 *
 * Three, and they are three different evenings: *you have reached your cap*
 * without which one is not an answer.
 */
enum WhatACapDoes: string implements AWordFromTheStack
{
    /** Stop fetching until the month turns over. */
    case Pause = 'pause';

    /** Keep going, slowly, so what is half-finished can finish. */
    case Throttle = 'throttle';

    /** Carry on; some caps cost money and some only cost speed. */
    case Continue = 'continue';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** Whether an operator may choose it for what reaching the cap does: every way the stack names. */
    public function mayBeChosen(): bool
    {
        return match ($this) {
            self::Pause, self::Throttle, self::Continue => true,
            self::Something => false,
        };
    }

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Pause, self::Throttle, self::Continue => sprintf('stacks.line.cap.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }

    /** The catalogue key for this as a choice of what reaching the cap does, on its chip. */
    public function saidAsAChoice(): string
    {
        return match ($this) {
            self::Pause, self::Throttle, self::Continue => sprintf('stacks.line_change.exceeded.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
