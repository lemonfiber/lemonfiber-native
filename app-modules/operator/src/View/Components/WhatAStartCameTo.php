<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\HowTheVerbWent;

use function view;

/**
 * What a start came to, or a switch of forms, which starts the new set the same way: said in one place, so neither leaves out what the other says.
 */
final class WhatAStartCameTo extends Component
{
    public function __construct(public readonly HowTheVerbWent $came) {}

    public function render(): View
    {
        return view('operator::components.what-a-start-came-to');
    }
}
