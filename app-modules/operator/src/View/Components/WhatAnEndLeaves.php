<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AnEndAsShown;

use function view;

/**
 * What ending a grant leaves with the plugin: that it may still hold the credential, and the command that takes that copy back, wherever a grant is shown ended.
 */
final class WhatAnEndLeaves extends Component
{
    public function __construct(public readonly AnEndAsShown $leaves) {}

    public function render(): View
    {
        return view('operator::components.what-an-end-leaves');
    }
}
