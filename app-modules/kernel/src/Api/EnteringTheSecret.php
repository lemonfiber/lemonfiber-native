<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The operator entering a missing secret a service held back waits for, as the action the core is asked by.
 */
enum EnteringTheSecret: string implements AnAction
{
    case EnterIt = 'enter_it';

    public function asked(): string
    {
        return match ($this) {
            self::EnterIt => 'settings-secret',
        };
    }
}
