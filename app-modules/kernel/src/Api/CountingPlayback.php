<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Asking a stack how counting what is played stands, filling in what was played before it listened, and proving it.
 */
interface CountingPlayback
{
    /** Ask a stack where counting what is played stands, or come away with a reason. */
    public function counted(Stack $stack, Session $session): WhatPlaybackCountingSays;

    /**
     * Fill in what the media server reports was played before the recorder heard it.
     *
     * @return WhatBecameOfTheWork<ThePlaybackCounted>
     */
    public function backfill(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * Read the play recorded last back from the media server.
     *
     * @return WhatBecameOfTheWork<ThePlaybackCounted>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * What became of a proof, by the handle it answered.
     *
     * @return WhatBecameOfTheWork<ThePlaybackCounted>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork;
}
