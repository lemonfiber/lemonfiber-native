<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * The two shapes what reading an announce watcher's filters again came to arrives in, by the word the `announce` envelope tags each with.
 */
enum HowAReloadWent: string implements AWordFromTheStack
{
    case Loaded = 'loaded';

    case Unanswered = 'unanswered';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
