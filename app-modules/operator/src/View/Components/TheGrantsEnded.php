<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AGrantEndedAsShown;

use function view;

/**
 * Each grant an install, update, removal or filler change ended or would end, with what ending it leaves with the plugin.
 */
final class TheGrantsEnded extends Component
{
    /** @param list<AGrantEndedAsShown> $ended */
    public function __construct(public readonly array $ended) {}

    public function render(): View
    {
        return view('operator::components.the-grants-ended');
    }
}
