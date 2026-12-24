<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * The two shapes a download client's answer about its limits arrives in, by the word the `bandwidth` envelope tags each with.
 */
enum HowAClientAnswered: string implements AWordFromTheStack
{
    case Held = 'held';

    case Silent = 'silent';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
