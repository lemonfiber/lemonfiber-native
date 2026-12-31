<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `household` envelope that no other envelope this module reads carries.
 *
 * {@see \Modules\Sdk\Api\WireField} holds the words more than one envelope
 * carries; this holds the rest of this one's.
 */
enum HouseholdField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** How big a request is thought to be, and whether anybody measured it. */
    case Estimate = 'estimate';

    /** Where people make their account, where the media server signs its own people in. */
    case SignsInItself = 'signs_in_itself';

    /** Whether the figure beside it was measured rather than worked out. */
    case Measured = 'measured';

    /**
     * The sentences a member is owed, written to them by the core.
     *
     * A list of strings and never parts to assemble: what a surface renders
     * here is what the core wrote, because a surface composing its own wording
     * from a policy and a standing would be a second voice able to disagree
     * with it.
     */
    case ToHandOver = 'to_hand_over';

    /** The other members one ask the core keeps is also for, by name. */
    case AlsoAsked = 'also_asked';

    /** How a member gets in. */
    case WayIn = 'way_in';

    /** The same, in the stack's words. */
    case WaySaid = 'way_said';

    /** When a member signed in with their one-time code. */
    case CodeUsed = 'code_used';

    /** When a member was invited or reset, while that stands open. */
    case InvitedAt = 'invited_at';

    /** When the stack last tried a member's account. */
    case TriedAt = 'tried_at';

    /** The lock on a member's account, where it is locked or was left off. */
    case Locked = 'locked';
}
