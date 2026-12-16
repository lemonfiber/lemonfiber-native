<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * What came of flagging a subtitle: what the core says of it, or the reason the core did not say.
 */
final readonly class HowFlaggingASubtitleWent
{
    private function __construct(private WhatCameOfTheFlag|Obstacle $answer) {}

    /** The core answered. */
    public static function answered(WhatCameOfTheFlag $answer): self
    {
        return new self($answer);
    }

    /** It did not, and this is why. */
    public static function refused(Obstacle $why): self
    {
        return new self($why);
    }

    /**
     * Say what happens in both cases, and get back what you built.
     *
     * @template TAnswered of object
     * @template TRefused of object
     *
     * @param  Closure(WhatCameOfTheFlag): TAnswered  $answered
     * @param  Closure(Obstacle): TRefused  $refused
     * @return TAnswered|TRefused
     */
    public function either(Closure $answered, Closure $refused): object
    {
        return $this->answer instanceof WhatCameOfTheFlag ? $answered($this->answer) : $refused($this->answer);
    }
}
