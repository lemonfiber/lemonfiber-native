<?php

declare(strict_types=1);

namespace Modules\Household\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Household\Internal\ViewModels\WhatIsNotWorkingNow;

use function view;

/**
 * That an act beside it is not working right now, in the core's words, or nothing where the core named it not.
 */
final class NotWorkingNow extends Component
{
    public function __construct(public readonly WhatIsNotWorkingNow $now) {}

    public function render(): View
    {
        return view('household::components.not-working-now');
    }
}
