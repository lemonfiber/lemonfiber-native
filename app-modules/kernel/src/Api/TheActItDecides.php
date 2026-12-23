<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_all;

/**
 * Whether an act the stack's words decide may be offered: not where any of them is a word this app has no word for.
 */
final readonly class TheActItDecides
{
    /** Whether the act these words decide may be offered. */
    public static function isOffered(AWordFromTheStack ...$words): bool
    {
        return array_all($words, static fn(AWordFromTheStack $word): bool => $word->value !== TheWordsForSomethingElse::WORD);
    }
}
