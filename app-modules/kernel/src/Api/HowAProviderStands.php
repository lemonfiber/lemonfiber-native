<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Where one subtitle provider stands, by the wire's word.
 */
enum HowAProviderStands: string implements AWordFromTheStack
{
    /** It answers. */
    case Working = 'working';

    /** It is not in use. */
    case Off = 'off';

    /** It answers again only after a time it gave. */
    case RateLimited = 'rate-limited';

    /** It could not be reached. */
    case Unavailable = 'unavailable';

    /** It refused the finder. */
    case Refused = 'refused';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for this state, on the subtitle finder's screen. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Something => TheWordsForSomethingElse::SAID,
            self::Working, self::Off, self::RateLimited, self::Unavailable, self::Refused => sprintf('subtitles.provider.%s', $this->value),
        };
    }
}
