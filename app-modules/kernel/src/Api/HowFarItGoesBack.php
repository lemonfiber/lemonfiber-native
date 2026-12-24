<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * How far one change the stack made could be put back.
 *
 * Three, and the contract closes the set: `whole`, `partial`, `none`, held to
 * the wire by `EveryWireValueIsACaseTest`. A word this app has no case for is
 * read as `Something` rather than drawn as the nearest one: the nearest one to
 * an unknown word about undoing something is a guess about whether it can be
 * undone. It decides whether putting the run back is offered, so a run holding
 * one is shown and not offered.
 *
 * **`None` is a case, not an absence.** A change which cannot be reversed
 * says so rather than omitting the field, and a nullable reversal is exactly
 * the omission: a row with nothing where *how to put it
 * back* belongs reads as a row nobody thought about, and an operator deciding
 * whether to try is owed the difference.
 */
#[DecidesAnAct]
enum HowFarItGoesBack: string implements AWordFromTheStack
{
    /** Everything it did can be put back. */
    case Whole = 'whole';

    /** Some of it can, and some of it could not. */
    case Partial = 'partial';

    /** None of it can. */
    case None = 'none';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Whole, self::Partial, self::None => sprintf('stacks.reversal.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
