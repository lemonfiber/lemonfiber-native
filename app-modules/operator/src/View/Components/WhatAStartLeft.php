<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\HowTheVerbWent;

use function view;

/**
 * What stands after a start, or a switch of forms, that the operator has to know of: their own edits, what runs otherwise than it is written, the moves on offer, the guards, and what runs without the render devices.
 */
final class WhatAStartLeft extends Component
{
    public function __construct(public readonly HowTheVerbWent $came) {}

    public function render(): View
    {
        return view('operator::components.what-a-start-left');
    }
}
