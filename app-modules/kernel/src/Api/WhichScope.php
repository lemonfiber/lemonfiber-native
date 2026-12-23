<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The word inside a copy's `scope` that says which of the three it is.
 *
 * It decides what putting the copy back overwrites, so a copy of a scope this
 * app has no word for is shown and not offered to be put back.
 */
#[DecidesAnAct]
enum WhichScope: string implements AWordFromTheStack
{
    /** Every service, lemonfiber's own configuration, and the stack. */
    case WholeStack = 'whole_stack';

    /** One named service. */
    case Service = 'service';

    /** A setup lemonfiber does not manage. */
    case Existing = 'existing';

    /** A scope the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
