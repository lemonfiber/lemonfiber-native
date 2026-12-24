<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * The three standings of a lift of the line's limits, by the word the `bandwidth` envelope tags each with.
 */
enum HowALiftStood: string implements AWordFromTheStack
{
    case None = 'none';

    case InForce = 'in-force';

    case Expired = 'expired';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
