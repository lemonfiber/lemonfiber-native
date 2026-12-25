<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\TheServicesLeftRunningAsShown;

use function view;

/** Every service an act could not stop again, under the stack's reason, each named on its own. */
final class ServicesLeftRunning extends Component
{
    /** @param list<TheServicesLeftRunningAsShown> $groups */
    public function __construct(public readonly array $groups) {}

    public function render(): View
    {
        return view('operator::components.services-left-running');
    }
}
