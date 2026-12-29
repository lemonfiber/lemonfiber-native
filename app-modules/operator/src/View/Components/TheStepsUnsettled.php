<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AStepUnsettledAsShown;
use Modules\Operator\Internal\ViewModels\TheStepsUnsettledAsShown;

use function view;

/** Each step after an act that did not come through, ahead of what the act came to, or under it where the act did not hold. */
final class TheStepsUnsettled extends Component
{
    /** @var list<AStepUnsettledAsShown> the steps, where this is the place they go */
    public readonly array $here;

    public function __construct(public readonly TheStepsUnsettledAsShown $steps, bool $under = false)
    {
        $this->here = $steps->under === $under ? $steps->steps : [];
    }

    public function render(): View
    {
        return view('operator::components.the-steps-unsettled');
    }
}
