<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the core says came of a member's flag of a subtitle.
 */
enum WhatCameOfTheFlag: string implements AWordFromTheStack
{
    /** The subtitle was taken away and another is being looked for. */
    case Looking = 'looking';

    /** No subtitle was placed for the title in that language. */
    case NonePlaced = 'none-placed';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
