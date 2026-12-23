<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\AProofAsShown;

use function view;

/** One proof, what it asks and establishes, of which service, and what it came to. */
final class AProof extends Component
{
    public function __construct(public readonly AProofAsShown $proof) {}

    public function render(): View
    {
        return view('operator::components.a-proof');
    }
}
