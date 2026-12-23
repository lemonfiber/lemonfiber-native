<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\TheProofsOwedAsShown;

use function view;

/** What the proofs owed the services an act started came to, drawn first in what the act came to. */
final class WhatTheProofsCameTo extends Component
{
    public function __construct(public readonly TheProofsOwedAsShown $proofs) {}

    public function render(): View
    {
        return view('operator::components.what-the-proofs-came-to');
    }
}
