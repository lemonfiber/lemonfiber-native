<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where library cleanup stands, as the stack answers it.
 */
enum WhereCleanupStands: string
{
    /** No media server reports what is played, or no curator files video, so cleanup does not run. */
    case Unconfigured = 'unconfigured';

    /** No plan is waiting to be confirmed. */
    case Idle = 'idle';

    /** A plan answered by a rehearsal, nothing removed. */
    case DryRun = 'dry-run';

    /** A plan is drawn and waits for the operator to confirm it. */
    case AwaitingConfirmation = 'awaiting-confirmation';

    /** A confirmed plan is being applied. */
    case Cleaning = 'cleaning';

    /** The record of playback, the request service or a curator could not be read, so no candidate is chosen. */
    case Degraded = 'degraded';

    /** The operator holds cleanup: plans are drawn, none applied. */
    case Held = 'held';

    /** The key for this state, on the cleanup screen. */
    public function saidOnTheScreen(): string
    {
        return sprintf('cleanup.state.%s', $this->value);
    }
}
