<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Which sort of thing an alert tells the operator, from the closed list the core publishes.
 *
 * Each stack says which of these it raises, and the notification page offers
 * a switch for each of those and for no other: the kinds are the core's, never
 * the app's. Declared in the contract's order, which is the order the page
 * draws them in. The value is the wire's word and what a kept choice names the
 * kind by.
 *
 * It decides what switching a kind off silences, so a kind this app has no
 * word for is shown, still reaches the phone, and is not offered a switch.
 */
#[DecidesAnAct]
enum KindOfNotification: string implements AWordFromTheStack
{
    /** A condition at warning or worse, at its onset and its resolution. */
    case Problem = 'problem';

    /** Work the operator asked for, finished. */
    case Completion = 'completion';

    /** An update to the stack or to lemonfiber, available. */
    case Update = 'update';

    /** A backup that succeeded. */
    case Backup = 'backup';

    /** A household member's request, newly waiting on the operator. */
    case Request = 'request';

    /** An invitation accepted, declined or lapsed. */
    case Member = 'member';

    /** Something a member asked for has arrived: the one kind a member is told. */
    case Ready = 'ready';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for what the kind is called on the notification page. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Problem, self::Completion, self::Update, self::Backup, self::Request, self::Member, self::Ready => sprintf('notifications.kind.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
