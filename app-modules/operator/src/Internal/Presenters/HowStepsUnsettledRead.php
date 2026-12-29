<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\TheStepsUnsettled;
use Modules\Operator\Internal\ViewModels\AStepUnsettledAsShown;

/** Each step after an act that did not come through, as the rows a screen draws. */
final readonly class HowStepsUnsettledRead
{
    /** @return list<AStepUnsettledAsShown> */
    public function these(TheStepsUnsettled $steps): array
    {
        $shown = [];

        foreach ($steps as $step) {
            $shown[] = new AStepUnsettledAsShown($step->step(), $step->why(), $step->remedy()->action(), $step->remedy()->detail());
        }

        return $shown;
    }
}
