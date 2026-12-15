<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `viewing-history` envelope that no other envelope this module reads carries.
 */
enum ViewingHistoryField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Where the record's history begins. */
    case Begins = 'begins';

    /** When a member started something. */
    case Watched = 'watched';

    /** How far through they got. */
    case Completion = 'completion';

    /** How many percent of the way through. */
    case Percent = 'percent';
}
