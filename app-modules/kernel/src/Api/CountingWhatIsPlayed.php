<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the playback screen asks a stack to do.
 */
enum CountingWhatIsPlayed: string implements AnAction
{
    /** Fill in what was played before the recorder heard it. */
    case Backfill = 'playback-stats-backfill';

    /** Read the play recorded last back from the media server. */
    case Prove = 'playback-stats-prove';

    public function asked(): string
    {
        return $this->value;
    }
}
