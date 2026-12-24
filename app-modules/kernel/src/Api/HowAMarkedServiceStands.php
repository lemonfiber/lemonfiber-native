<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Where a mark the stack keeps after a proof did not hold left its service, by the word the stack names it with. */
enum HowAMarkedServiceStands: string implements AWordFromTheStack
{
    /** Stopped again because a proof owed it did not hold. */
    case StoppedAgain = 'stopped';

    /** Left running though a proof owed it did not hold, because it could not be stopped. */
    case LeftRunning = 'running';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
