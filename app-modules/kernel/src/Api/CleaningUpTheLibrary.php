<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Asking a stack how library cleanup stands, drawing a plan, applying the plan the operator confirmed, and proving it.
 */
interface CleaningUpTheLibrary
{
    /** Ask a stack where library cleanup stands, or come away with a reason. */
    public function cleanup(Stack $stack, Session $session): WhatCleanupSays;

    /**
     * Draw a plan: every candidate, nothing removed.
     *
     * @return WhatBecameOfTheWork<TheCleanup>
     */
    public function plan(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * Apply the plan drawn with this id, and no other.
     *
     * @return WhatBecameOfTheWork<TheCleanup>
     */
    public function apply(Stack $stack, Session $session, ACleanupPlanId $plan): WhatBecameOfTheWork;

    /**
     * Prove cleanup against the record of playback, the request service and the curators.
     *
     * @return WhatBecameOfTheWork<TheCleanup>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * What became of a plan, an apply or a proof, by the handle it answered.
     *
     * @return WhatBecameOfTheWork<TheCleanup>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork;
}
