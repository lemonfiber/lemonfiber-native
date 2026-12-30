<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\TheStepsUnsettled;
use Modules\Operator\Internal\ViewModels\AStepUnsettledAsShown;
use Modules\Operator\Internal\ViewModels\TheStepsUnsettledAsShown;

/** Each step after an act that did not come through, as a screen draws it, claiming the act was done only where it was, and going under what it came to where it did not hold. */
final readonly class HowStepsUnsettledRead
{
    /** These, with nothing said of whether the act was done. */
    public function these(TheStepsUnsettled $steps): TheStepsUnsettledAsShown
    {
        return new TheStepsUnsettledAsShown($this->rows($steps));
    }

    /** These after what an operator asked for was done. */
    public function afterItHeld(TheStepsUnsettled $steps): TheStepsUnsettledAsShown
    {
        return new TheStepsUnsettledAsShown($this->rows($steps), 'health.unsettled.held.heading', 'health.unsettled.held.means');
    }

    /** These after what an operator asked for, said to be done only where it held. */
    public function after(bool $held, TheStepsUnsettled $steps): TheStepsUnsettledAsShown
    {
        return $held ? $this->afterItHeld($steps) : $this->under($steps);
    }

    /** These under what an act came to, with nothing said of whether it was done. */
    public function under(TheStepsUnsettled $steps): TheStepsUnsettledAsShown
    {
        return new TheStepsUnsettledAsShown($this->rows($steps), under: true);
    }

    /** These after an act that failed, left by what was done before it did. */
    public function afterItFailed(TheStepsUnsettled $steps): TheStepsUnsettledAsShown
    {
        return new TheStepsUnsettledAsShown($this->rows($steps), 'health.unsettled.failed.heading', 'health.unsettled.failed.means', under: true);
    }

    /** @return list<AStepUnsettledAsShown> */
    private function rows(TheStepsUnsettled $steps): array
    {
        $shown = [];

        foreach ($steps as $step) {
            $shown[] = new AStepUnsettledAsShown($step->step(), $step->why(), $step->remedy()->action(), $step->remedy()->detail());
        }

        return $shown;
    }
}
