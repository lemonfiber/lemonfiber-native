<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\TheWordsForSomethingElse;

use function sprintf;

/**
 * A kind of title as a catalogue key: the key a pattern names for it, or the shared words for one this app has no word for.
 */
final readonly class HowAKindOfTitleReads
{
    public function __construct(private string $pattern) {}

    public function of(KindOfTitle $kind): string
    {
        return match ($kind) {
            KindOfTitle::Film, KindOfTitle::Series, KindOfTitle::Music, KindOfTitle::Books,
            KindOfTitle::Comics, KindOfTitle::Audiobooks, KindOfTitle::Podcasts => sprintf($this->pattern, $kind->value),
            KindOfTitle::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
