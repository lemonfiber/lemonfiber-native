<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\TheBackupsAsShown;

use function view;

/** The backups a removal leaves: where they are, how many, that they hold credentials, how one is put back and how they go for good. Nothing where the stack said nothing of them. */
final class TheBackups extends Component
{
    public function __construct(public readonly ?TheBackupsAsShown $backups) {}

    public function render(): View
    {
        return view('operator::components.the-backups');
    }
}
