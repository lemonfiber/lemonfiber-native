<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * Whether a dashboard panel's source answered, as the panel says it in its `panel` word.
 */
enum HowAPanelCameBack: string implements AWordFromTheStack
{
    /** The source answered, and the panel's `data` is its content. */
    case Ready = 'ready';

    /** The source could not be reached, and the panel's `data` says why. */
    case Unavailable = 'unavailable';

    /** The source has not answered yet, and a snapshot that follows fills the panel. */
    case Pending = 'pending';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
