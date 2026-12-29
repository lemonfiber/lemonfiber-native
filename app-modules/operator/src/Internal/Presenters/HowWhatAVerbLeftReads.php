<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\WhatAVerbLeftAsItWas;
use Modules\Operator\Internal\ViewModels\AContainerLeftOverAsShown;
use Modules\Operator\Internal\ViewModels\WhatAVerbLeftAsShown;

/** What a verb left running, as the rows a screen draws. */
final readonly class HowWhatAVerbLeftReads
{
    public function of(WhatAVerbLeftAsItWas $left): WhatAVerbLeftAsShown
    {
        $outside = [];

        foreach ($left->runningOutsideTheirFence() as $service) {
            $outside[] = $service->named();
        }

        $leftOver = [];

        foreach ($left as $container) {
            $leftOver[] = new AContainerLeftOverAsShown($container->service(), $container->removedWith(), $container->lostItsNetwork());
        }

        return new WhatAVerbLeftAsShown($left->whatTheHouseholdMisses(), $outside, $leftOver, new HowRunsStillGoingRead()->these($left->stillGoing()));
    }
}
