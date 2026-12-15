<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What a cross-seed pass decided for one match, by the wire's word.
 */
enum WhatAMatchCameTo: string
{
    /** Added, seeding from the files on disk. */
    case Added = 'added';

    /** What a dry run would add. */
    case WouldAdd = 'would-add';

    /** The layout differs. */
    case NearMiss = 'near-miss';

    /** Only part of the data matches. */
    case Partial = 'partial';

    /** Left alone, by an exclusion or because it already seeds there. */
    case Skipped = 'skipped';

    /** Refused, because the source and the link are not on one filesystem. */
    case Refused = 'refused';

    /** The key for this decision's group, on the cross-seeding screen. */
    public function saidOnTheScreen(): string
    {
        return sprintf('cross_seeding.decision.%s', $this->value);
    }
}
