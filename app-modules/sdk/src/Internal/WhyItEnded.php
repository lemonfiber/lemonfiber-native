<?php

declare(strict_types=1);

namespace Modules\Sdk\Internal;

use Lemonfiber\Sdk\UnrecognisedWord;
use Modules\Kernel\Api\WhyTheWorkEnded;

/**
 * Why work ended, as the client hands it to the ended arm of a job's standing.
 *
 * The client hands a reason it was not generated with on as {@see UnrecognisedWord};
 * its word is read through {@see TheWord} as every other reason is, so one this
 * app has no word for is `Something`.
 */
final readonly class WhyItEnded
{
    /**
     * The reason the stack gave, read as its case, or as `Something` where this app has no word for it.
     */
    public static function of(string|UnrecognisedWord $why): WhyTheWorkEnded
    {
        return TheWord::in(WhyTheWorkEnded::tryFrom($why instanceof UnrecognisedWord ? $why->word : $why), WhyTheWorkEnded::Something);
    }
}
