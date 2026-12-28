<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

use function view;

/** What somebody has to do or avoid because of a release, above what it changed. */
final class WhatAReleaseAsks extends Component
{
    /** @param list<string> $notices */
    public function __construct(public readonly array $notices) {}

    public function render(): View
    {
        return view('operator::components.what-a-release-asks');
    }
}
