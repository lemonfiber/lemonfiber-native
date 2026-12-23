<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use BackedEnum;

/**
 * A word of a closed set the stack says, with the case `Something` for a word this app has no word for.
 *
 * A newer stack adds words under the same wire version, so an answer can hold
 * one this app was built without. It is read as `Something`, valued
 * {@see TheWordsForSomethingElse::WORD}, and shown as such, and the rest of the
 * answer is read as it came.
 */
interface AWordFromTheStack extends BackedEnum {}
