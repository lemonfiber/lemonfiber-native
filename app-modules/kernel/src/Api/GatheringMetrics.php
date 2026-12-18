<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Asking a stack how its metrics pipeline stands, writing its scrape targets and dashboards again, and proving it.
 */
interface GatheringMetrics
{
    /** Ask a stack where its metrics pipeline stands, or come away with a reason. */
    public function metrics(Stack $stack, Session $session): WhatTheMetricsSay;

    /**
     * Write the scrape targets and the dashboards again from the stack's definition.
     *
     * @return WhatBecameOfTheWork<TheMetricsPipeline>
     */
    public function regenerate(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * Run the pipeline's checks.
     *
     * @return WhatBecameOfTheWork<TheMetricsPipeline>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork;

    /**
     * What became of a regenerating or a proof, by the handle it answered.
     *
     * @return WhatBecameOfTheWork<TheMetricsPipeline>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork;
}
