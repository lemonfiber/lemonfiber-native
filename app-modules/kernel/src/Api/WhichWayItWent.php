<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Which way a condition the core alerted on went: it started, or it stopped having started.
 */
enum WhichWayItWent: string implements AWordFromTheStack
{
    case Onset = 'onset';

    case Resolved = 'resolved';

    /** Something the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
