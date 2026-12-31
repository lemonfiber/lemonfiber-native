<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** How the lock the media server put on somebody's account stands. */
enum HowALockStands: string implements AWordFromTheStack
{
    /** No password opens the account until the lock is over. */
    case Held = 'held';

    /** Somebody switched the account off while it was locked, so it stays off. */
    case LeftOff = 'left-off';

    /** The account stays off, because who switched it off could not be told. */
    case NotTold = 'not-told';

    /** In a way this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** Whether the account opens again by itself once the lock is over. */
    public function opensByItself(): bool
    {
        return $this === self::Held;
    }
}
