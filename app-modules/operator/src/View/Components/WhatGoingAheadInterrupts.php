<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

use function view;

/** What going ahead now interrupts: the downloads named above it, and whatever is downloading at a client that did not say. */
final class WhatGoingAheadInterrupts extends Component
{
    public function __construct(public readonly bool $named, public readonly bool $untold) {}

    public function render(): View
    {
        return view('operator::components.what-going-ahead-interrupts');
    }
}
