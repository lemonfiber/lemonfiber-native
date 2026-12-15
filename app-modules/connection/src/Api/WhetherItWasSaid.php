<?php

declare(strict_types=1);

namespace Modules\Connection\Api;

/**
 * What came of a member's screen looking whether to say the app is in use.
 */
enum WhetherItWasSaid
{
    /** Said, and the core renewed the member's grant. */
    case Said;

    /** Said, and the core renewed nothing. */
    case Refused;

    /** Said since the app last came in front, and less than a day ago, for this member. */
    case NotDue;

    /** Not a member's session in front of somebody, so there is nothing to say. */
    case NothingToSay;
}
