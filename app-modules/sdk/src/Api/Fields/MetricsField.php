<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `metrics` envelope that no other envelope this module reads carries.
 */
enum MetricsField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Each dashboard generated from the stack. */
    case Dashboards = 'dashboards';

    /** Whether a dashboard's file was changed by hand or is gone, or each dashboard the renderer holds that is not as generated. */
    case Drifted = 'drifted';

    /** How many series past the most a target keeps were dropped today. */
    case Dropped = 'dropped';

    /** Each panel of a dashboard that draws nothing from the store. */
    case Empty = 'empty';

    /** When a target was last scraped. */
    case LastScrape = 'last_scrape';

    /** The bytes the store is projected to hold. */
    case ProjectedBytes = 'projected_bytes';

    /** The renderer settled in the stack, where one is. */
    case Renderer = 'renderer';

    /** Why no dashboard carries an address, and how to serve the web console so each does. */
    case Unaddressed = 'unaddressed';
}
