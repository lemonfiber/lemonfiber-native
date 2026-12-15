<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Asking a stack about its cross-seeding, starting a pass, as a dry run or adding what it matches, and proving its wiring.
 */
interface CrossSeeding
{
    /** Ask a stack where its cross-seeding stands, or come away with a reason. */
    public function crossSeeding(Stack $stack, Session $session): WhatCrossSeedingSays;

    /**
     * Start a pass as a dry run, which adds nothing and lists what it would add.
     *
     * @return WhatBecameOfTheWork<TheCrossSeeding>
     */
    public function look(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * Start a pass that adds what it matches, from the files on disk.
     *
     * @return WhatBecameOfTheWork<TheCrossSeeding>
     */
    public function searchAndAdd(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * Run the wiring proof.
     *
     * @return WhatBecameOfTheWork<TheCrossSeeding>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * What became of a proof, by the handle it answered.
     *
     * @return WhatBecameOfTheWork<TheCrossSeeding>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork;
}
