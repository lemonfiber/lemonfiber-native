<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `update` envelope that no other envelope this module reads carries.
 *
 * {@see \Modules\Sdk\Api\WireField} holds the words more than one envelope
 * carries; this holds the rest of this one's.
 */
enum UpdateField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** The releases inside the changelog, newest as the stack ordered them. */
    case Releases = 'releases';

    /** How one service's share of an applied update finished. */
    case Ending = 'ending';

    /** Each service an update started and stopped again, because it did not run before. */
    case LeftStopped = 'left_stopped';

    /** Each service an update stopped for its backup and did not start again, with why. */
    case StayedDown = 'stayed_down';

    /** Whether everything running stops while an update makes its backup. */
    case BacksUp = 'backs_up';

    /** The service an update stops that answers at the household's names. */
    case Proxy = 'proxy';

    /** Why the stack is not as the update found it, where it is not. */
    case Halted = 'halted';
}
