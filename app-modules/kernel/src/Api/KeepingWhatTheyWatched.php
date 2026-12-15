<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Asking a stack what one member watched, and hiding it or showing it again, as that member.
 */
interface KeepingWhatTheyWatched
{
    /** What the member watched, as the stack answers whoever signed in. */
    public function watched(Stack $stack, Session $session, Whose $whose): WhatTheirHistorySays;

    /** Hide the signed-in member's own, so the stack answers it to nobody until it is shown again. */
    public function hide(Stack $stack, Session $session): WhatTheirHistorySays;

    /** Show it again. */
    public function showAgain(Stack $stack, Session $session): WhatTheirHistorySays;
}
