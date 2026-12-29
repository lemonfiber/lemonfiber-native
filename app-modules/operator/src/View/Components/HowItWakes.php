<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\HowItWakesAsShown;

use function view;

/** Whether a command does its work on time, when it last did, and why its last try came to nothing. */
final class HowItWakes extends Component
{
    public function __construct(public readonly HowItWakesAsShown $wakes) {}

    public function render(): View
    {
        return view('operator::components.how-it-wakes');
    }
}
