<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\ARunStillGoingAsShown;

use function view;

/** Each scheduled run that goes on after a stop, as a remark beside what the act came to. */
final class TheRunsStillGoing extends Component
{
    /** @param list<ARunStillGoingAsShown> $runs */
    public function __construct(public readonly array $runs) {}

    public function render(): View
    {
        return view('operator::components.the-runs-still-going');
    }
}
