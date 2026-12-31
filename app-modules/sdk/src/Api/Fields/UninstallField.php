<?php

declare(strict_types=1);

namespace Modules\Sdk\Api\Fields;

use Modules\Sdk\Api\NamesAWireField;
use Modules\Sdk\Api\SaysWhereItSits;

/**
 * What the wire calls each field of the `uninstall` envelope that no other envelope this module reads carries.
 *
 * {@see \Modules\Sdk\Api\WireField} holds the words more than one envelope
 * carries; this holds the rest of this one's, and the words the `uninstall`
 * read is asked with.
 */
enum UninstallField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Which of the four removals: asked for on the read, and answered. */
    case Tier = 'tier';

    /** What a removal takes, in the operator's words. */
    case Removes = 'removes';

    /** What beneath the data location the stack did not put there. */
    case Foreign = 'foreign';

    /** What is still coming down, which stopping would interrupt. */
    case Coming = 'coming';

    /** Whether every source a removal needed answered. */
    case Complete = 'complete';

    /** Whether the data location is on a network share or a drive that unplugs. */
    case Volume = 'volume';

    /** The backups a removal leaves, before it and after. */
    case Backups = 'backups';

    /** Which of the four sorts of thing one line is. */
    case Sort = 'sort';

    /** The credentials a removal destroyed, said rather than left to be inferred. */
    case Credentials = 'credentials';

    /** The download clients a removal stops that did not say what they are downloading. */
    case ComingUnread = 'coming_unread';
}
