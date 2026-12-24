<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where the user and group the stack's services run as come from, as the stack says it.
 */
enum WhereTheServiceUserComesFrom: string implements AWordFromTheStack
{
    case Set = 'set';

    case PartSet = 'part-set';

    case StackOwner = 'stack-owner';

    /** Where they come from, in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for the line saying where they come from. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Set, self::PartSet, self::StackOwner => sprintf('settled.runs_as_from.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
