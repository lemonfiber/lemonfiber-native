<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

/**
 * How far through a play got, by the wire's word.
 */
enum HowFarAPlayCame: string
{
    case Finished = 'finished';

    case Partly = 'partly';

    case Unknown = 'unknown';
}
