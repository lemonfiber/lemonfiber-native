<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * The two shapes an indexer's answer to a cross-seed pass arrives in, by the word the `cross-seed` envelope tags each with.
 */
enum HowAnIndexerAnswered: string implements AWordFromTheStack
{
    case Answered = 'answered';

    case Failed = 'failed';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
