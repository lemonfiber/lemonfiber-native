<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The core's two settings for counting what is played, by the names the stack keeps them under.
 */
enum ThePlaybackSettings: string
{
    use PicksItsFewSettings;

    /** Whether each member's viewing history is kept and answered. */
    case MemberHistory = 'LEMONFIBER_MEMBER_HISTORY';

    /** How many days playback statistics are kept. */
    case KeepDays = 'LEMONFIBER_PLAYBACK_KEEP_DAYS';
}
