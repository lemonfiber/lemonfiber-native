<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the core says came of a member's flag of a subtitle.
 */
enum WhatCameOfTheFlag: string
{
    /** The subtitle was taken away and another is being looked for. */
    case Looking = 'looking';

    /** No subtitle was placed for the title in that language. */
    case NonePlaced = 'none-placed';
}
