<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

use function view;

/**
 * What a copy holds nothing of because no file was there, or that no copy was made, drawn as something to notice before what the act came to.
 */
final class WhatWasNotCopied extends Component
{
    /**
     * @param bool         $none  whether no copy was made at all
     * @param list<string> $names each part it holds nothing of, as the stack names it
     */
    public function __construct(public readonly bool $none = false, public readonly array $names = []) {}

    public function render(): View
    {
        return view('operator::components.what-was-not-copied');
    }
}
