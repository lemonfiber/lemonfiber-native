<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AStepUnsettledAsShown;

use function view;

/** Each step after an act that did not come through, above what the act came to. */
final class TheStepsUnsettled extends Component
{
    /** @param list<AStepUnsettledAsShown> $steps */
    public function __construct(public readonly array $steps) {}

    public function render(): View
    {
        return view('operator::components.the-steps-unsettled');
    }
}
