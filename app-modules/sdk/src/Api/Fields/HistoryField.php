<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `history` envelope that no other envelope this module reads carries.
 *
 * {@see \Modules\Sdk\Api\WireField} holds the words more than one envelope
 * carries; this holds the rest of this one's.
 */
enum HistoryField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** What one change did, in the operator's terms. */
    case Did = 'did';

    /**
     * How many changes the operation behind one change made, it among them.
     *
     * An operation is the unit an operator agreed to, so this is what a
     * single line would take with it if it were undone.
     */
    case Alongside = 'alongside';

    /** Whether putting a change back deletes files. */
    case DeletesFiles = 'deletes_files';

    /** The deletion a change was. */
    case Deleted = 'deleted';
}
