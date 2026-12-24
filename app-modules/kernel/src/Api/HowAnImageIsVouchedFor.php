<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the stack established of one image a plugin pins, by the word it writes it in.
 */
#[DecidesAnAct]
enum HowAnImageIsVouchedFor: string implements AWordFromTheStack
{
    /** A signature verified against a key named for it. */
    case Signed = 'signed';

    /** Nothing was established: no signature offered, no registry reached, or no key named. */
    case Unproven = 'unproven';

    /** A signature was offered and verified against none of the keys named. */
    case Refused = 'refused';

    /** A word the stack sends that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** How it stands, as a catalogue key. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Signed => 'plugins.image_signed',
            self::Unproven => 'plugins.image_unproven',
            self::Refused => 'plugins.image_refused',
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
