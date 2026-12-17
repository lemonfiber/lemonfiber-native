<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field that more than one envelope this module reads carries, where it holds a number. */
enum WireNumber: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** The figure inside an estimate, the room an answered cleanup gave back, and what the metrics store holds. */
    case Bytes = 'bytes';

    /** How many days a store keeps: playback statistics' and the metrics store's. */
    case KeepDays = 'keep_days';

    /**
     * What a service that has ended exited with, absent while it runs: on a
     * service in the listing, and on an item of the health summary that is a
     * service which stopped.
     */
    case Exit = 'exit';

    /** How far into a title a member is, in whole seconds: told by the player, and answered of what they were part-way through. */
    case Position = 'position';

    /** When a holding came out, where the core could date it: on the shelf, and on a title read in full. */
    case Year = 'year';

    /** A season's number: on a trace, and on an episode the household is playing. */
    case Season = 'season';

    /** How long a disturbance's clock runs for, and how long a lift of the line's limits has left or ran out ago. */
    case Seconds = 'seconds';

    /** How far along one download is, from none to a hundred. */
    case Progress = 'progress';

    /** A grace allowed before acting, in seconds: after a heartbeat was due, or before a new download is touched. */
    case GraceS = 'grace_s';
}
