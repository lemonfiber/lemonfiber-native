<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Whether a member's viewing history is kept and answered.
 */
enum HowTheirHistoryIsKept: string
{
    case Kept = 'kept';

    /** The operator turned members' history off, so none is kept or answered. */
    case Off = 'off';

    /** The member hid it, so it is answered to nobody until they show it again. */
    case Hidden = 'hidden';
}
