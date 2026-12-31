<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Whether the service that fills a capability runs now, as far as the stack said. */
enum WhetherAFillerRuns
{
    /** It runs. */
    case Runs;

    /** It does not run, so nothing answers for the capability. */
    case DoesNotRun;

    /** The stack did not say: the engine could not, or the service runs only at the times it names. */
    case NotSaid;
}
