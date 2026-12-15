<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the announces screen asks a stack to do.
 */
enum ActingOnTheAnnounces: string implements AnAction
{
    /** Read the filters again. */
    case Reload = 'announce-reload';

    /** Decide one announce line against the filters, grabbing nothing. */
    case Replay = 'announce-replay';

    /** Run the wiring proof. */
    case Prove = 'announce-prove';

    public function asked(): string
    {
        return $this->value;
    }
}
