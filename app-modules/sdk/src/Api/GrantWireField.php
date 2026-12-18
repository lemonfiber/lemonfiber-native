<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field of a credential grant ended or changed that more than one envelope this module reads carries. */
enum GrantWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** The grant a change to one ends or gives, or one an act ended. */
    case Grant = 'grant';

    /** The command that replaces a credential, taking back any copy a plugin kept. */
    case Rotate = 'rotate';
}
