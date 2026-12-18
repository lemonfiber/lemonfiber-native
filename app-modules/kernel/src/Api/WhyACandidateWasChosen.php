<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * The rule that chose a cleanup candidate, as the stack names it.
 */
enum WhyACandidateWasChosen: string
{
    /** Played at least once, nobody has played it within the idle days, no request for it is open and nobody who asked for it has left it unfinished within them. */
    case PlayedAndIdle = 'played-and-idle';

    /** The key for this rule, on a candidate. */
    public function saidOnTheScreen(): string
    {
        return sprintf('cleanup.rule.%s', $this->value);
    }
}
