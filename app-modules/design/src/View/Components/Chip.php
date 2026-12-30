<?php

declare(strict_types=1);

namespace Modules\Design\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Design\Api\WhichThemeIsOnTheGlass;
use Modules\Design\Internal\AsItIsRead;

use function view;

/**
 * One choice in a row of chips, drawn as chosen or not: which part of a list
 * is showing. A chip that is not a choice now is drawn and cannot be tapped.
 */
final class Chip extends Component
{
    public readonly string $named;

    public readonly string $label;

    public function __construct(
        WhichThemeIsOnTheGlass $glass,
        string $label,
        public readonly string $tap,
        public readonly bool $chosen = false,
        string $answersTo = '',
        public readonly bool $disabled = false,
    ) {
        $this->label = AsItIsRead::on($glass, $label);
        $this->named = $answersTo === '' ? $this->label : AsItIsRead::on($glass, $answersTo);
    }

    public function render(): View
    {
        return view('design::components.chip');
    }
}
