<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\HandingOver;
use Modules\Kernel\Api\WhatAnInstallDoes;
use Modules\Operator\Internal\ViewModels\WhatIsAskedOfACommand;
use Modules\Operator\Internal\ViewModels\WhatOneUnattendedCommandSays;

/** The question before a command is handed over, worded by what that does to it as it stands, or before it is taken back. */
final readonly class HowAHandoverIsAsked
{
    public function install(WhatOneUnattendedCommandSays $command): WhatIsAskedOfACommand
    {
        return new WhatIsAskedOfACommand(
            said: $command->installs->askedOnTheScreen(),
            meansSaid: $command->installs->meansOnTheScreen(),
            guards: $command->guards,
            unguarded: $command->guards !== [] && $command->installs === WhatAnInstallDoes::Restarts,
            asksWhichForms: $command->asksWhichForms,
        );
    }

    public function remove(): WhatIsAskedOfACommand
    {
        return new WhatIsAskedOfACommand(
            said: HandingOver::Remove->askedOnTheScreen(),
            meansSaid: HandingOver::Remove->meansOnTheScreen(),
            guards: [],
            unguarded: false,
            asksWhichForms: false,
        );
    }
}
