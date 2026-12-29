<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\HowItHasBeenWaking;
use Modules\Kernel\Api\HowItWakes;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\WhenItSays;
use Modules\Operator\Internal\ViewModels\HowItWakesAsShown;

/** How one command has been waking, with ages measured against the moment handed in and the state taken as the stack gave it. */
final readonly class HowACommandWakesReads
{
    public function in(HowItHasBeenWaking $waking, Instant $now): HowItWakesAsShown
    {
        return new HowItWakesAsShown(
            isLate: $waking->state() === HowItWakes::Late,
            said: $waking->state()->saidOnTheScreen(),
            lastSaid: $waking->lastCompleted()->isSaid() ? 'stacks.wakes.last_completed' : 'stacks.wakes.never',
            last: $this->ago($waking->lastCompleted(), $now),
            missedWhy: $waking->missedWhy(),
            missed: $this->ago($waking->missedAt(), $now),
        );
    }

    private function ago(WhenItSays $when, Instant $now): AgoAsShown
    {
        return $when->either(
            at: static fn(Instant $at): AgoAsShown => AgoAsShown::since($at, $now),
            unsaid: AgoAsShown::saysNothing(...),
        );
    }
}
