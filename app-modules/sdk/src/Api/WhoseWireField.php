<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls each field saying whose a thing is, which more than one envelope this module reads carries. */
enum WhoseWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** Whose credential a grant carries, or the tool that owns the running copy. */
    case Owner = 'owner';

    /** The host outside the stack that holds somebody's account, where one does. */
    case OwnAccount = 'own_account';
}
