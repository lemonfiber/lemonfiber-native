<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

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

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::SignedOut, self::StillSignedIn, self::NotKnown => sprintf('stacks.invitation.sign_out.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
