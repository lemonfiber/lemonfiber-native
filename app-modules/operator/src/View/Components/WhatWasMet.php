<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;

use function view;

/**
 * What stood in the way, drawn the one way: the stack's own words and every way out where it answered with a problem, and what happened with what to do about it everywhere else.
 */
final class WhatWasMet extends Component
{
    public function __construct(public readonly HowTheReadingWent $went) {}

    public function render(): View
    {
        return view('operator::components.what-was-met');
    }
}
