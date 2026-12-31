<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** The words more than one envelope says of files deleted by putting a run back. */
enum DeletionWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Every title whose files go. */
    case Deletes = 'deletes';

    /** What became of them, once the curator was asked. */
    case Became = 'became';

    /** Why there is no number of files. */
    case Uncounted = 'uncounted';
}
