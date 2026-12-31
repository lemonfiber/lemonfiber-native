<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `space` envelope that no other envelope this module reads carries.
 *
 * {@see \Modules\Sdk\Api\WireField} holds the words more than one envelope
 * carries; this holds the rest of this one's.
 */
enum SpaceField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** The volumes a stack watches. */
    case Volumes = 'volumes';

    /** Where the room on a machine went, one line per category. */
    case Consumption = 'consumption';

    /** What a set of files occupies. */
    case Tally = 'tally';

    /** What files would take with nothing shared. */
    case Logical = 'logical';

    /** What a volume has lost to files. */
    case Physical = 'physical';

    /** What getting a line's room back would cost. */
    case Reclaim = 'reclaim';

    /** What of the room could be got back, one line per category. */
    case Reclaimable = 'reclaimable';

    /** What became of an answered cleanup. */
    case Reclaimed = 'reclaimed';
}
