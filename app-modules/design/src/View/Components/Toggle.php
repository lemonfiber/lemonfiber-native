<?php

declare(strict_types=1);

namespace Modules\Design\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Design\Api\WhichThemeIsOnTheGlass;
use Modules\Design\Internal\AsItIsRead;

use function view;

/**
 * A setting that is on or off, with its label beside it.
 *
 * The platform's own switch, so the state is drawn as the platform draws it and
 * read aloud as on or off rather than by colour. The tap names a method, and
 * the platform hands it the switch's new state as its last argument. A switch
 * that cannot be used now is drawn, never hidden.
 */
final class Toggle extends Component
{
    public readonly string $named;

    public readonly string $label;

    public function __construct(
        WhichThemeIsOnTheGlass $glass,
        string $label,
        public readonly string $tap,
        public readonly bool $on = false,
        string $answersTo = '',
        public readonly bool $disabled = false,
    ) {
        $this->label = AsItIsRead::on($glass, $label);
        $this->named = $answersTo === '' ? $this->label : AsItIsRead::on($glass, $answersTo);
    }

    public function render(): View
    {
        return view('design::components.toggle');
    }
}
