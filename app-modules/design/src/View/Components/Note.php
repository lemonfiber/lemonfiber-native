<?php

declare(strict_types=1);

namespace Modules\Design\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Design\Api\WhichThemeIsOnTheGlass;
use Modules\Design\View\ReadsItsSlot;

use function view;

/**
 * The quieter line, read after the one above it.
 *
 * It can be read aloud as something other than what it shows, where what fits
 * on the line is a shortening of something a listener is owed in full.
 */
final class Note extends Component
{
    use ReadsItsSlot;

    /** @param string $answersTo what a screen reader says for it, where that is not what it shows */
    public function __construct(WhichThemeIsOnTheGlass $glass, public readonly string $answersTo = '')
    {
        $this->glass = $glass;
    }

    public function render(): View
    {
        return view('design::components.note');
    }
}
