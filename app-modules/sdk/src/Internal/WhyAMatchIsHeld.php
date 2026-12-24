<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * The two shapes why an announce match is held arrives in, by the word the `announce` envelope tags each with.
 */
enum WhyAMatchIsHeld: string implements AWordFromTheStack
{
    case Capped = 'capped';

    case Unanswered = 'unanswered';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
