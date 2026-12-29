<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\HowTheyGetInAsShown;

use function view;

/** How one member gets in, and whether their account is locked. */
final class HowTheyGetIn extends Component
{
    public function __construct(public readonly HowTheyGetInAsShown $getsIn) {}

    public function render(): View
    {
        return view('operator::components.how-they-get-in');
    }
}
