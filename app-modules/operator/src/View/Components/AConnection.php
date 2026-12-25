<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AConnectionAsShown;

use function view;

/** One connection the stack reported, in its own state, with the stack's words and what it breaks. */
final class AConnection extends Component
{
    public function __construct(public readonly AConnectionAsShown $connection) {}

    public function render(): View
    {
        return view('operator::components.a-connection');
    }
}
