<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field about backups, or about doing by hand what lemonfiber does not, that more than one envelope this module reads carries. */
enum WireBackup: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Archives: the copies a machine holds, by name, or how many a directory of them holds. */
    case Archives = 'archives';

    /** Newest: the archive made last, by its path. */
    case Newest = 'newest';

    /** Backup: what the stack says about a backup before something goes. */
    case Backup = 'backup';

    /** By hand: how to take away on this platform what lemonfiber leaves. */
    case ByHand = 'by_hand';
}
