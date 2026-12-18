<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What asking a curator to remove one file came to.
 */
enum WhatRemovingAFileCameTo: string
{
    /** It was removed. */
    case Removed = 'removed';

    /** It was kept: the curator could not be asked, or refused. */
    case Kept = 'kept';

    /** It was gone already, by other means. */
    case AlreadyGone = 'already-gone';

    /** The key for this outcome, on a file of the last apply. */
    public function saidOnTheScreen(): string
    {
        return sprintf('cleanup.came_to.%s', $this->value);
    }
}
