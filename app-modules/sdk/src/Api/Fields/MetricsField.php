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

    /** How many series past the most a target keeps were dropped today. */
    case Dropped = 'dropped';

    /** When a target was last scraped. */
    case LastScrape = 'last_scrape';

    /** The bytes the store is projected to hold. */
    case ProjectedBytes = 'projected_bytes';
}
