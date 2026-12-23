<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\DecidesAnAct;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * The words an automation's read tags a credential with: taken, or not taken under the word its envelope gives that.
 *
 * Whether the torrent client takes the cross-seed tool's credential decides
 * whether a pass that adds is offered.
 */
#[DecidesAnAct]
enum HowACredentialWasTaken: string implements AWordFromTheStack
{
    case Accepted = 'accepted';

    case Refused = 'refused';

    case Halted = 'halted';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
