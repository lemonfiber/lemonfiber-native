<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * The core's two settings for a running backup or restore, by the names the stack keeps them under.
 */
enum TheCopySettings: string
{
    use PicksItsFewSettings;

    /** How fast a backup writes at most. */
    case BackupLimit = 'LEMONFIBER_BACKUP_LIMIT';

    /** How many minutes a copy may write nothing before it reads stalled. */
    case StalledAfter = 'LEMONFIBER_COPY_STALLED_MINUTES';
}
