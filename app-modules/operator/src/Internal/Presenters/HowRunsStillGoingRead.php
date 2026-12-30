<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\TheRunsStillGoing;
use Modules\Operator\Internal\ViewModels\ARunStillGoingAsShown;

/** Each scheduled run that goes on after a stop, as the rows a screen draws. */
final readonly class HowRunsStillGoingRead
{
    /** @return list<ARunStillGoingAsShown> */
    public function these(TheRunsStillGoing $runs): array
    {
        $shown = [];

        foreach ($runs as $run) {
            $shown[] = new ARunStillGoingAsShown($run->service()->named(), $run->endedWith());
        }

        return $shown;
    }
}
