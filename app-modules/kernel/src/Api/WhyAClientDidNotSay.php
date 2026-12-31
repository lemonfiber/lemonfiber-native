<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Why a download client did not say what it is downloading. */
enum WhyAClientDidNotSay: string implements AWordFromTheStack
{
    /** It did not answer. */
    case Silent = 'silent';

    /** It answered, and would not say. */
    case Refused = 'refused';

    /** lemonfiber has no way to ask it. */
    case Unasked = 'unasked';

    /** For a reason this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The key for the line naming the client, saying why, and that it cannot be told whether anything is downloading there. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Silent => 'health.coming.unsaid.silent',
            self::Refused => 'health.coming.unsaid.refused',
            self::Unasked => 'health.coming.unsaid.unasked',
            self::Something => 'health.coming.unsaid.something',
        };
    }
}
