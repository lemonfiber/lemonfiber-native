<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * How an added cross-seed's link was formed, by the wire's word.
 */
enum HowALinkFormed: string
{
    /** A hardlink, sharing the source's inode. */
    case Hardlink = 'hardlink';

    /** A symlink, where a hardlink could not form. */
    case Symlink = 'symlink';

    /** The key for this link, on the cross-seeding screen. */
    public function saidOnTheScreen(): string
    {
        return sprintf('cross_seeding.link.%s', $this->value);
    }
}
