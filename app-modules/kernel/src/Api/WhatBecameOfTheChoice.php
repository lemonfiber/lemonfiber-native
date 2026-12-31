<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What the stack did with a quality choice, in its own word for it.
 *
 * *Pending*, *unchanged* and *rehearsed* write nothing and could be read as if
 * they had: a pending choice waits on a yes, an unchanged one is already on
 * record, and a rehearsed one is what a choice would come to. Each has a
 * sentence of its own, and none is *recorded*'s. It decides whether the yes to
 * a reviewed choice is offered.
 */
#[DecidesAnAct]
enum WhatBecameOfTheChoice: string implements AWordFromTheStack
{
    /** The choice was only shown; nothing was asked to change. */
    case Shown = 'shown';

    /** The choice was recorded. */
    case Recorded = 'recorded';

    /** The choice would be recorded, and this was a rehearsal, so it was not. */
    case Rehearsed = 'rehearsed';

    /** The choice was reviewed and nothing was written, so it waits on a yes. */
    case Pending = 'pending';

    /** The choice is the one already on record, so there was nothing to write. */
    case Unchanged = 'unchanged';

    /** The recorded preset was put back over a hand-edited configuration. */
    case Reapplied = 'reapplied';

    /** Putting the preset back was rehearsed, and nothing was written. */
    case WouldReapply = 'would-reapply';

    /** Each curator's difference from the preset was recorded and applied. */
    case Synced = 'synced';

    /** A sync was rehearsed: each curator's difference was answered, and nothing was written. */
    case WouldSync = 'would-sync';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Shown, self::Recorded, self::Rehearsed, self::Pending, self::Unchanged, self::Reapplied, self::WouldReapply, self::Synced, self::WouldSync => sprintf('quality.became.%s', $this->value),
        };
    }
}
