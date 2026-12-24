<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * How far setup got on a stack, as the stack says it.
 */
enum HowFarSetupGot: string implements AWordFromTheStack
{
    case None = 'none';

    case PartWay = 'part-way';

    case Done = 'done';

    /** How far setup got, in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** Whether setup is finished. */
    public function isDone(): bool
    {
        return $this === self::Done;
    }
}
