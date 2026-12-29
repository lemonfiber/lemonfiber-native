<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** How somebody in the household gets in to their account. */
enum HowSomebodyGetsIn: string implements AWordFromTheStack
{
    /** Nobody got in yet. */
    case Invited = 'invited';

    /** With a password of their own. */
    case Password = 'password';

    /** With a one-time code, no password being chosen. */
    case Code = 'code';

    /** With the name alone. */
    case Open = 'open';

    /** The stack could not tell. */
    case NotKnown = 'not-known';

    /** In a way this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
