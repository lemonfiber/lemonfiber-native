<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the cleanup screen asks a stack to do.
 */
enum CleaningUpWhatIsIdle: string implements AnAction
{
    /** Draw a plan: every candidate, nothing removed. */
    case Plan = 'cleanup-plan';

    /** Remove the files of the plan the operator confirmed, and no other. */
    case Apply = 'cleanup-apply';

    /** Prove cleanup against the record of playback, the request service and the curators. */
    case Prove = 'cleanup-prove';

    public function asked(): string
    {
        return $this->value;
    }
}
