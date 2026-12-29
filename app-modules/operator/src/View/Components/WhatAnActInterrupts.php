<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\WhatIsComingDownAsShown;

use function view;

/**
 * What a plugin's act would interrupt, drawn above its yes, or the next frame asked for while that is still to be asked.
 */
final class WhatAnActInterrupts extends Component
{
    /**
     * @param ?WhatIsComingDownAsShown $comingDown what the stack said is still coming down, or null where nothing is to be said of it
     * @param bool                     $waits      whether it is still to be asked
     */
    public function __construct(public readonly ?WhatIsComingDownAsShown $comingDown, public readonly bool $waits) {}

    public function render(): View
    {
        return view('operator::components.what-an-act-interrupts');
    }
}
