<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\ATitleDeletedAsShown;

use function view;

/** Each title whose files putting a run back deletes, drawn the same before the yes, after it and in the history. */
final class TheTitlesDeleted extends Component
{
    /** @param list<ATitleDeletedAsShown> $titles */
    public function __construct(public readonly array $titles) {}

    public function render(): View
    {
        return view('operator::components.the-titles-deleted');
    }
}
