<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A member's app saying it is in use, as the action the core is asked by.
 */
enum KeepingTheGrantStanding: string implements AnAction
{
    case SayItIsInUse = 'say_it_is_in_use';

    public function asked(): string
    {
        return match ($this) {
            self::SayItIsInUse => 'spoke',
        };
    }
}
