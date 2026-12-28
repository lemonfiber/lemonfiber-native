<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field about what is left after an act held, that more than one envelope this module reads carries. */
enum WireAftermath: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Unsettled: each step after an act that did not come through, and each check of an install nothing could be concluded about. */
    case Unsettled = 'unsettled';

    /** Still going: each scheduled run that goes on after a stop. */
    case StillGoing = 'still_going';

    /** Stop: the command that ends such a run before it ends by itself. */
    case Stop = 'stop';

    /** Halted: why an update left the stack down, or whether new downloads are stopped for want of room. */
    case Halted = 'halted';

    /** Outside: what an uninstall leaves as it is beyond the stack, or each service beyond a guard's forms that still has the lost location. */
    case Outside = 'outside';

    /** What went on without a copy: the paths an adoption's copy holds nothing of, or whether a removal made none. */
    case NotBackedUp = 'not_backed_up';
}
