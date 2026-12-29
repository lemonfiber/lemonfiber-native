<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\WhereTheyWereSignedOutAsShown;

use function view;

/** Where a reset signs somebody out, before the yes and after it. */
final class WhereTheyWereSignedOut extends Component
{
    public function __construct(public readonly WhereTheyWereSignedOutAsShown $signedOut) {}

    public function render(): View
    {
        return view('operator::components.where-they-were-signed-out');
    }
}
