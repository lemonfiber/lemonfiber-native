<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * What sort of thing one line of what a removal reaches is.
 */
enum WhatSortItIs: string implements AWordFromTheStack
{
    /** A container the engine is holding. */
    case Container = 'container';

    /** A network the containers were on. */
    case Network = 'network';

    /** An image that was pulled. */
    case Image = 'image';

    /** A directory or a file on the machine. */
    case Path = 'path';

    /** A job the machine keeps running for lemonfiber. */
    case Job = 'job';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this sort of thing, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Container, self::Network, self::Image, self::Path, self::Job => sprintf('uninstall.sort.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
