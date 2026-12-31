<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** The words more than one envelope says of a disk. */
enum RoomWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Which disk a reading is about. */
    case Role = 'role';

    /** Where it is mounted. */
    case Point = 'point';

    /** What is free on it. */
    case Free = 'free';

    /** What is on its way to it. */
    case Committed = 'committed';

    /** What will be free once that has landed. */
    case Projected = 'projected';

    /** How far its figures can be relied on. */
    case Reading = 'reading';

    /** Whether that reading is live, or of an earlier moment. */
    case As = 'as';
}
