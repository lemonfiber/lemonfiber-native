<?php

declare(strict_types=1);

namespace Modules\Design\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Design\Api\WhichThemeIsOnTheGlass;
use Modules\Design\View\ReadsItsSlot;

use function view;

/** A line read as it is written. */
final class Body extends Component
{
    use ReadsItsSlot;

    /** @param bool $asSent whether its line ends are meant, as those of a text somebody wrote for the person reading it are */
    public function __construct(WhichThemeIsOnTheGlass $glass, public readonly bool $asSent = false)
    {
        $this->glass = $glass;
    }

    public function render(): View
    {
        return view('design::components.body');
    }
}
