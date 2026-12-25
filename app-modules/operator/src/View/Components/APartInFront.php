<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\APartInFrontAsShown;

use function view;

/** A part in front of a service that could not be claimed or whose holder could not be checked, with the adapter asked and the stack's reason. */
final class APartInFront extends Component
{
    public function __construct(public readonly APartInFrontAsShown $part) {}

    public function render(): View
    {
        return view('operator::components.a-part-in-front');
    }
}
