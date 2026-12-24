<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where a month stands against a declared cap.
 */
enum WhereTheMonthStands: string implements AWordFromTheStack
{
    /** Comfortably inside it. */
    case Within = 'within';

    /** Close enough that there is still time to do something. */
    case Warning = 'warning';

    /** Reached, and the declared behaviour applies. */
    case Exceeded = 'exceeded';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Within, self::Warning, self::Exceeded => sprintf('stacks.line.month.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
