<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Why work ended before it finished, as the stack says it.
 */
enum WhyTheWorkEnded: string implements AWordFromTheStack
{
    case Released = 'released';

    case LetGo = 'let-go';

    case Quiet = 'quiet';

    /** A reason the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
