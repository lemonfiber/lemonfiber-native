<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AnUpdateUndoneAsShown;

use function view;

/** Each update of a plugin that is undone, or would be, with what becomes of the data of each service. */
final class TheUpdatesUndone extends Component
{
    /** @param list<AnUpdateUndoneAsShown> $updates */
    public function __construct(public readonly array $updates) {}

    public function render(): View
    {
        return view('operator::components.the-updates-undone');
    }
}
