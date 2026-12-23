<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AServiceMarkedAsShown;

use function view;

/** A service the stack marked because a proof owed it did not hold: still running or stopped again, with the proofs the mark names or that they were held back. */
final class AServiceMarked extends Component
{
    public function __construct(public readonly AServiceMarkedAsShown $mark) {}

    public function render(): View
    {
        return view('operator::components.a-service-marked');
    }
}
