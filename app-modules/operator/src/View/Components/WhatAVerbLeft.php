<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\WhatAVerbLeftAsShown;

use function view;

/** What a verb left running that is not as the stack is written, under what the verb came to. */
final class WhatAVerbLeft extends Component
{
    public function __construct(public readonly WhatAVerbLeftAsShown $left) {}

    public function render(): View
    {
        return view('operator::components.what-a-verb-left');
    }
}
