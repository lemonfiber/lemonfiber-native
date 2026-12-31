<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\APresetAsShown;

use function view;

/** One quality preset, in force or asked for, with what an hour of it takes and what playing it costs. */
final class APreset extends Component
{
    public function __construct(public readonly APresetAsShown $preset) {}

    public function render(): View
    {
        return view('operator::components.a-preset');
    }
}
