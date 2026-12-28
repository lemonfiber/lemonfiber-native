<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field of a plugin's update that can be undone or was, which the record and the report of putting a run back both carry. */
enum UndoWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** The moment a service's data goes back to, or null where it stays as it is. */
    case GoesBackTo = 'goes_back_to';

    /** Whether the household's accounts go back with a service's data. */
    case Accounts = 'accounts';
}
