<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A member's app saying it is in use, so the grant it plays on holds.
 *
 * The core renews a member's grant to play only when the member's own client
 * says so with `spoke`, never on a read or another action (`D11-R23`). Sent with
 * the member's own session; the operator's is refused by the core.
 */
interface SayingItIsInUse
{
    /** Say that the app holding this member's session is in use on this stack. */
    public function spoke(Stack $stack, Session $session): HowSayingItIsInUseWent;
}
