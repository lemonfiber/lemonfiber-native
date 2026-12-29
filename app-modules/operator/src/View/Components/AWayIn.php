<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AWayInAsShown;

use function view;

/** What somebody is handed to get in with: the app's link, the page's, and a one-time code. */
final class AWayIn extends Component
{
    public function __construct(public readonly AWayInAsShown $in) {}

    public function render(): View
    {
        return view('operator::components.a-way-in');
    }
}
