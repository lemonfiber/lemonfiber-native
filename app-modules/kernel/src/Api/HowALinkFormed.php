<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * How an added cross-seed's link was formed, by the wire's word.
 */
enum HowALinkFormed: string implements AWordFromTheStack
{
    /** A hardlink, sharing the source's inode. */
    case Hardlink = 'hardlink';

    /** A symlink, where a hardlink could not form. */
    case Symlink = 'symlink';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this link, on the cross-seeding screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Hardlink, self::Symlink => sprintf('cross_seeding.link.%s', $this->value),
        };
    }
}
