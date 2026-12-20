<?php

declare(strict_types=1);

namespace Modules\Operator\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Modules\Operator\Internal\ViewModels\TheSecretEntryTurnedOutToBe;
use Modules\Operator\Internal\WhereAStackIs;

use function view;

/** What entering a secret came to, drawn once on the screen that took it. */
final class WhatEnteringCameTo extends Component
{
    /**
     * @param TheSecretEntryTurnedOutToBe $going                where entering has got to
     * @param string                      $open                 the secret whose field is open, by its name
     * @param bool                        $settingsWouldNotOpen whether the app's settings failed to open
     * @param WhereAStackIs               $goes                 where the stack's screens are
     */
    public function __construct(
        public readonly TheSecretEntryTurnedOutToBe $going,
        public readonly string $open,
        public readonly bool $settingsWouldNotOpen,
        public readonly WhereAStackIs $goes,
    ) {}

    public function render(): View
    {
        return view('operator::components.what-entering-came-to');
    }
}
