<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

/** What the wire calls an act, which more than one envelope this module reads carries. */
enum ActWireField: string implements NamesAWireField
{
    use SaysWhereItSits;

    /** One act: one a run took on an item, or one of a member's own acts the stack says is not working right now. */
    case Act = 'act';
}
