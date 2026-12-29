<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

use function view;

/**
 * Every running service a plugin's install or update, or a start or a switch that installs parts, stops and starts again beside what it installs, drawn before the yes and only where there is one.
 */
final class WhatStartsAgain extends Component
{
    /**
     * @param list<string> $services each service, in the stack's order
     * @param bool         $reading  whether nothing has happened yet
     */
    public function __construct(public readonly array $services, public readonly bool $reading) {}

    public function render(): View
    {
        return view('operator::components.what-starts-again');
    }
}
