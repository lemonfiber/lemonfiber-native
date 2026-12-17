<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `cleanup` envelope that no other envelope this module reads carries.
 */
enum CleanupField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** How many days without a play keep an item from being a candidate. */
    case IdleDays = 'idle_days';

    /** Whether the plan drawn last matched nothing. */
    case NothingMatches = 'nothing_matches';

    /** How many bytes applying a plan reclaims. */
    case Reclaims = 'reclaims';

    /** When a plan was drawn. */
    case Drawn = 'drawn';

    /** What the household's playback says of a candidate. */
    case Evidence = 'evidence';

    /** How many plays of a candidate were finished. */
    case Finished = 'finished';

    /** When anybody last played a candidate. */
    case LastPlayed = 'last_played';

    /** The rule that chose a candidate. */
    case Rule = 'rule';

    /** How large a file is, in bytes. */
    case Size = 'size';
}
