<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AGrantChangeAsShown;
use Modules\Operator\Internal\ViewModels\AnOffer;

use function view;

/**
 * Ending or giving one grant, as the stack read it or as it came to: the grant, what restarts, that the plugin stays installed, and what ending it leaves with the plugin.
 */
final class TheGrantChange extends Component
{
    public function __construct(public readonly AGrantChangeAsShown $change, public readonly AnOffer $offer) {}

    public function render(): View
    {
        return view('operator::components.the-grant-change');
    }
}
