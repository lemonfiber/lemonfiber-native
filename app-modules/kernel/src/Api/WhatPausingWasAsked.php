<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Which of pausing or resuming every download client the stack says a rehearsal or a run was for.
 *
 * The stack's word, read back from its report; {@see WhatToDoWithTheDownloads}
 * is the app's own act. A yes carries the act back to the stack, so a word this
 * app has no word for is shown and its yes is not offered.
 */
#[DecidesAnAct]
enum WhatPausingWasAsked: string implements AWordFromTheStack
{
    /** Stop every client fetching. */
    case Pause = 'pause';

    /** Let every client fetch again. */
    case Resume = 'resume';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
