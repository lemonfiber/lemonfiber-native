<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `announce` envelope that no other envelope this module reads carries.
 */
enum AnnounceField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Each download destination's credential. */
    case Destinations = 'destinations';

    /** Each filter, or how many a reload loaded, or why each passed a replayed line over. */
    case Filters = 'filters';

    /** One filter, by its name. */
    case Filter = 'filter';

    /** What reading the filters again came to. */
    case Reloaded = 'reloaded';

    /** The decision a replay came to. */
    case Replayed = 'replayed';

    /** How many lines were recorded unparsed and skipped. */
    case Unparsed = 'unparsed';

    /** When a channel last delivered a line. */
    case LastLine = 'last_line';

    /** Whether a filter holds at its cap. */
    case Capped = 'capped';

    /** Whether a filter is enabled. */
    case Enabled = 'enabled';

    /** Grabs: inside a filter's window now, or allowed by its cap. */
    case Grabs = 'grabs';

    /** When a filter last matched. */
    case LastMatched = 'last_matched';

    /** Whether a filter is enabled and matched nothing over the silence window. */
    case Silent = 'silent';
}
