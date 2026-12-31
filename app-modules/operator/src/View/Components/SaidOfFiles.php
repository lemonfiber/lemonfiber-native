<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\FilesAsShown;

use function view;

/** One sentence about a title's files: how many and how large, or why that is not known. */
final class SaidOfFiles extends Component
{
    public function __construct(public readonly FilesAsShown $files) {}

    public function render(): View
    {
        return view('operator::components.said-of-files');
    }
}
