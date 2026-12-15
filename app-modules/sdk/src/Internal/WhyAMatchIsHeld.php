<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

/**
 * The two shapes why an announce match is held arrives in, by the word the `announce` envelope tags each with.
 */
enum WhyAMatchIsHeld: string
{
    case Capped = 'capped';

    case Unanswered = 'unanswered';
}
