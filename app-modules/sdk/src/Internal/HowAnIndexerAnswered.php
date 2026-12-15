<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

/**
 * The two shapes an indexer's answer to a cross-seed pass arrives in, by the word the `cross-seed` envelope tags each with.
 */
enum HowAnIndexerAnswered: string
{
    case Answered = 'answered';

    case Failed = 'failed';
}
