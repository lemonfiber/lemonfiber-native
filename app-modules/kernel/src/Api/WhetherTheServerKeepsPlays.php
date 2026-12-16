<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Whether the media server keeps a report of what was played before the recorder heard it.
 */
enum WhetherTheServerKeepsPlays: string
{
    case Kept = 'kept';

    /** It does not, so nothing older than the recorder's first wake is held. */
    case NotKept = 'not-kept';

    /** It has not been asked yet. */
    case Unasked = 'unasked';

    /** The key for this answer, on the playback screen. */
    public function saidOnTheScreen(): string
    {
        return sprintf('playback.reporting.%s', $this->value);
    }
}
