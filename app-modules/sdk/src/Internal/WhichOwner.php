<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;
use Modules\Kernel\Api\TheWordsForSomethingElse;

/**
 * The words the `settings` envelope says whose a setting or a secret is with.
 */
enum WhichOwner: string implements AWordFromTheStack
{
    case Core = 'core';

    case Namespace = 'namespace';

    /** An owner the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
