<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * Which of a disturbance's two shapes one arrived in, as its `bound` tag says it.
 */
enum HowADisturbanceIsBound: string implements AWordFromTheStack
{
    /** It has a clock on it: `seconds` is the longest it runs. */
    case Bounded = 'bounded';

    /** Nothing bounds it: `until` is what it waits for. */
    case OpenEnded = 'open-ended';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
