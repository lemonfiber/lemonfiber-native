<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A member saying a subtitle on a title of theirs is wrong, as the action the core is asked by.
 */
enum SayingASubtitleIsWrong: string implements AnAction
{
    case FlagIt = 'flag_it';

    public function asked(): string
    {
        return match ($this) {
            self::FlagIt => 'subtitle-flag',
        };
    }
}
