<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Modules\Kernel\Api\AWordFromTheStack;

/**
 * A word of a closed set an answer carries, read as its case, or as the set's `Something` where this app has no word for it.
 *
 * The one place an answer's word becomes a case: `TheWord::in(Set::tryFrom($said), Set::Something)`.
 * A word this app was built without is never a reason to refuse the answer or
 * drop the entry holding it.
 */
final readonly class TheWord
{
    /**
     * The case found, or the set's `Something` where none was.
     *
     * @template TWord of AWordFromTheStack
     *
     * @param  TWord|null $found
     * @param  TWord      $something
     * @return TWord
     */
    public static function in(?AWordFromTheStack $found, AWordFromTheStack $something): AWordFromTheStack
    {
        return $found ?? $something;
    }
}
