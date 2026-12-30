<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One step after an act that did not come through, in the stack's words. */
final readonly class AStepUnsettledAsShown
{
    /**
     * @param string $step   what the step was
     * @param string $why    why it did not come through
     * @param string $remedy what to do about it
     * @param string $detail where to look or the command that does it, or empty
     */
    public function __construct(public string $step, public string $why, public string $remedy, public string $detail) {}
}
