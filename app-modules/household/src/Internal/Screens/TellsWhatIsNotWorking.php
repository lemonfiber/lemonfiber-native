<?php

declare(strict_types=1);

namespace Modules\Household\Internal\Screens;

use Modules\Household\Internal\ViewModels\WhatIsNotWorkingNow;
use Modules\Kernel\Api\AMembersAct;
use Native\Mobile\Edge\NativeComponent;

/**
 * Beside an act a member's screen offers, that the house says it is not working right now.
 *
 * Read from what is held of what the house serves, so it asks nothing of
 * the house on its own.
 *
 * @phpstan-require-extends NativeComponent
 */
trait TellsWhatIsNotWorking
{
    /** Whether the house says this act is not working right now, and what it says of it. */
    public function whatIsNotWorking(AMembersAct $act): WhatIsNotWorkingNow
    {
        return WhatIsNotWorkingNow::of($this->around->whatIsNotWorking($this->stack()), $act);
    }
}
