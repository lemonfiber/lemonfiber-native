<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Asking a stack about its announce-driven grabbing, reloading its filters, replaying a line through them and proving its wiring.
 */
interface GrabbingFromAnnounces
{
    /** Ask a stack where its announce-driven grabbing stands, or come away with a reason. */
    public function announces(Stack $stack, Session $session): WhatTheAnnouncesSay;

    /**
     * Have the watcher read its filters again.
     *
     * @return WhatBecameOfTheWork<TheAnnounces>
     */
    public function reload(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * Decide one announce line against the filters, grabbing nothing.
     *
     * @return WhatBecameOfTheWork<TheAnnounces>
     */
    public function replay(Stack $stack, Session $session, ALineToReplay $line): WhatBecameOfTheWork;

    /**
     * Run the wiring proof.
     *
     * @return WhatBecameOfTheWork<TheAnnounces>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * What became of a proof, by the handle it answered.
     *
     * @return WhatBecameOfTheWork<TheAnnounces>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork;
}
