<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Whether a reset is for somebody who lost a device, which signs them out everywhere it can. */
enum WhetherADeviceIsLost
{
    case Lost;

    case NoneLost;
}
