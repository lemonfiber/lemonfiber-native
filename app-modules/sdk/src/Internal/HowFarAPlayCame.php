<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * How far through a play got, by the wire's word.
 */
enum HowFarAPlayCame: string implements AWordFromTheStack
{
    case Finished = 'finished';

    case Partly = 'partly';

    case Unknown = 'unknown';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
