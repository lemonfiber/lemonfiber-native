<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Whether a one-time code is asked for beside a personal link. */
enum WhetherACodeIsWanted
{
    case Wanted;

    case Unwanted;
}
