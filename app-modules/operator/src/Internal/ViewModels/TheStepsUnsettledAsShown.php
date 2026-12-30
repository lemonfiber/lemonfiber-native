<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** Each step after an act that did not come through, with what may be said of the act itself. */
final readonly class TheStepsUnsettledAsShown
{
    /**
     * @param list<AStepUnsettledAsShown> $steps   each step, in the stack's order; none where every one came through
     * @param string                      $heading the key over them
     * @param string                      $means   the key under that, which says the act was done only where it is known to have been
     * @param bool                        $under   whether they go under what the act came to rather than ahead of it, as they do where it did not hold
     */
    public function __construct(public array $steps = [], public string $heading = 'health.unsettled.heading', public string $means = 'health.unsettled.means', public bool $under = false) {}
}
