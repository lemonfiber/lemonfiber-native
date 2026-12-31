<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AServiceFellAsShown;

use function view;

/** Each service a start brought up that did not stay up. */
final class WhatDidNotStayUp extends Component
{
    /** @param list<AServiceFellAsShown> $fell */
    public function __construct(public readonly array $fell) {}

    public function render(): View
    {
        return view('operator::components.what-did-not-stay-up');
    }
}
