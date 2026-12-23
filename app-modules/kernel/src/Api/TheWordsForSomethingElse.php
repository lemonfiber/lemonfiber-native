<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The case every word from the stack has for a word this app has no word for, and the catalogue keys every screen says it with.
 */
final readonly class TheWordsForSomethingElse
{
    /** The value of each set's `Something` case. */
    public const string WORD = 'something';

    /** Where the word would stand. */
    public const string SAID = 'words.something_else';

    /** In place of an act such a word decides. */
    public const string NOT_OFFERED = 'words.update_to_do_it';
}
