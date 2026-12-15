<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

/**
 * The two shapes what reading an announce watcher's filters again came to arrives in, by the word the `announce` envelope tags each with.
 */
enum HowAReloadWent: string
{
    case Loaded = 'loaded';

    case Unanswered = 'unanswered';
}
