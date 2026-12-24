<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One of a household member's own acts that a service the house runs can stall, by the word the core names it with.
 */
enum AMembersAct: string implements AWordFromTheStack
{
    /** Playing what the house holds. */
    case Play = 'play';

    /** Asking for something. */
    case Ask = 'ask';

    /** Watching live TV. */
    case LiveTv = 'live-tv';

    /** Signing in. */
    case SignIn = 'sign-in';

    /** An act the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
