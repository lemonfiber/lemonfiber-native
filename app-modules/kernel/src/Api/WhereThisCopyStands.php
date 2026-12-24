<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where the running copy of lemonfiber stands against what has been released.
 *
 * *The check failed* is its own case and never reads as current: a copy nobody
 * could check is not a copy that is up to date.
 */
enum WhereThisCopyStands: string implements AWordFromTheStack
{
    /** What is running is the newest released. */
    case Current = 'current';

    /** A newer version has been released. */
    case UpdateAvailable = 'update-available';

    /** Something other than lemonfiber owns this copy and replaces it. */
    case ManagedExternally = 'managed-externally';

    /** Whether a newer version exists could not be checked. */
    case CheckFailed = 'check-failed';

    /** A standing the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Current, self::UpdateAvailable, self::ManagedExternally, self::CheckFailed => sprintf('stacks.itself.standing.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
