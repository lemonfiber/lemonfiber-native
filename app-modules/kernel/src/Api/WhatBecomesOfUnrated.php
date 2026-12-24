<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What happens to material the media server has no rating for.
 *
 * The case values are the words an invitation's answer reports it in. The
 * action is asked in two other words, `block` and `allow`, which
 * {@see self::asked()} spells: one setting, named once on the way out and once
 * on the way back, and neither spelling is this app's to change.
 *
 * It decides what an invitation writes on the account, so a rehearsal naming
 * one this app has no word for is not offered to be sent.
 */
#[DecidesAnAct]
enum WhatBecomesOfUnrated: string implements AWordFromTheStack
{
    /** Material with no rating is held back from them. */
    case HeldBack = 'held-back';

    /** Material with no rating is let through to them. */
    case LetThrough = 'let-through';

    /** What becomes of unrated material, in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The word the `invite` action is asked with for this. */
    public function asked(): string
    {
        return match ($this) {
            self::HeldBack => 'block',
            self::LetThrough => 'allow',
            self::Something => throw NotAWordToSend::for('rule for unrated material'),
        };
    }

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::HeldBack, self::LetThrough => sprintf('stacks.invitation.unrated.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
