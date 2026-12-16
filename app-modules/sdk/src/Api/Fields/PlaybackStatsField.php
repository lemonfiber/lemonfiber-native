<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `playback-stats` envelope that no other envelope this module reads carries.
 */
enum PlaybackStatsField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** How far the backfill has come. */
    case Backfill = 'backfill';

    /** Each day kept, oldest first. */
    case Days = 'days';

    /** One day kept, as the stack writes it. */
    case Day = 'day';

    /** How many days are kept. */
    case KeepDays = 'keep_days';

    /** When a session was last heard. */
    case LastHeard = 'last_heard';

    /** Whether the figures are the last known. */
    case Stale = 'stale';

    /** Whether the media server keeps a report of what was played. */
    case Reporting = 'reporting';
}
