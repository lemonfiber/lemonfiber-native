<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/** What a `replay` says of the alerts that follow it, by the word the wire spells it with. */
enum WhatAReplayHolds: string implements AWordFromTheStack
{
    /** Every alert raised since the id the stream was opened after. */
    case EveryAlert = 'whole';

    /** The alerts still kept, where some raised since are not. */
    case ThoseStillKept = 'partial';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
