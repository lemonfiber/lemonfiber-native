<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Whether a reset signed somebody out of one place. */
enum HowASignOutWent: string implements AWordFromTheStack
{
    /** Every device is signed out there. */
    case SignedOut = 'signed-out';

    /** A device that was signed in there still is. */
    case StillSignedIn = 'still-signed-in';

    /** The stack could not tell. */
    case NotKnown = 'not-known';

    /** How it went, in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
