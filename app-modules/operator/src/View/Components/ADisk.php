<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AVolumeAsShown;

use function view;

/** One disk the stack measured, drawn the same wherever it is named. */
final class ADisk extends Component
{
    public function __construct(public readonly AVolumeAsShown $disk) {}

    public function render(): View
    {
        return view('operator::components.a-disk');
    }
}
