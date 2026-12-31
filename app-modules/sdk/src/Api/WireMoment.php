<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field that more than one envelope this module reads carries, where it holds a moment. */
enum WireMoment: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** When something happened, where the thing that wrote it said so. */
    case At = 'at';

    /**
     * When something was taken: the line's measurement, in seconds since the
     * epoch, and a support bundle, with the versions it came from.
     */
    case Taken = 'taken';

    /** When a check went wrong, in whole seconds since the epoch. */
    case Onset = 'onset';

    /** When something lapses, in seconds since the Unix epoch: a key's claim link, and a live stream's passes. */
    case Lapses = 'lapses';

    /** When a key was last used: an integration key last admitted, a phone key last proving a mint, where either has been. */
    case Used = 'used';

    /** When a phone key was registered: on the listing, and on a key just registered. */
    case Registered = 'registered';

    /** When a programme ends, on a channel now and in the guide. */
    case Ends = 'ends';

    /** The instant an automation's proof last ran. */
    case Checked = 'checked';

    /** The last day a member's grant to play holds, as `YYYY-MM-DD`: on a grant, and on its renewal. */
    case LastsUntil = 'lasts_until';

    /** Until when somebody's personal link is good, or was. */
    case LinkUntil = 'link_until';
}
