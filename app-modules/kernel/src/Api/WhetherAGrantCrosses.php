<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Whether a credential of another service crosses to a third-party plugin: granted, or waiting for the operator to grant it.
 */
enum WhetherAGrantCrosses: string
{
    case Granted = 'granted';
    case Waiting = 'waiting';
}
