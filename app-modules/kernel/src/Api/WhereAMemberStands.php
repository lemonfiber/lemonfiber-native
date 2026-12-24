<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where somebody with an account on the media server stands, each in its own words.
 *
 * An invitation that lapsed and one that was turned down are both an account
 * nobody took up, and they are not the same answer: one was never acted on,
 * and the other was refused by the person it was for.
 */
enum WhereAMemberStands: string implements AWordFromTheStack
{
    /** Invited, and the invitation is still open. */
    case Invited = 'invited';

    /** Invited, and the invitation lapsed before it was taken up. */
    case Lapsed = 'expired';

    /** Invited, and the invitee turned it down. */
    case Declined = 'declined';

    /** In the household. */
    case Active = 'active';

    /** In the household, with the account switched off. */
    case Suspended = 'suspended';

    /** A standing the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Invited, self::Lapsed, self::Declined, self::Active, self::Suspended => sprintf('stacks.invitation.member.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
