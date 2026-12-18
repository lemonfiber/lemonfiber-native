<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\GatheringWhatIsMeasured;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Operator\Internal\Presenters\HowTheMetricsRead;
use Modules\Operator\Internal\ViewModels\TheMetricsAsShown;
use Modules\Operator\Internal\ViewModels\TheRunTurnedOutToBe;
use Native\Mobile\Edge\NativeComponent;

/**
 * Writing the scrape targets and dashboards again, and running the pipeline's proof, from the metrics screen, with the pipeline as the stack then answers it.
 *
 * The screen that uses it takes {@see \Modules\Kernel\Api\GatheringMetrics}
 * as a private `$gathering`, {@see \Modules\Kernel\Api\SecureStorage} as a
 * private `$storage`, {@see \Modules\Kernel\Api\Clock} as a private
 * `$clock` and {@see \Modules\Kernel\Api\Encoding} as a private `$encoding`,
 * and holds its reading as a public `$answered`.
 *
 * @phpstan-require-extends NativeComponent
 */
trait GathersTheMetricsAgain
{
    /** @use AsksWorkOfWhatItShows<TheMetricsPipeline> */
    use AsksWorkOfWhatItShows;

    /** Write the scrape targets and the dashboards again from the stack's definition. */
    public function regenerate(): void
    {
        $this->sending(GatheringWhatIsMeasured::Regenerate, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->gathering->regenerate($stack, $session));
    }

    /** Run the pipeline's checks. */
    public function prove(): void
    {
        $this->sending(GatheringWhatIsMeasured::Prove, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->gathering->prove($stack, $session));
    }

    protected function whatTheJobCameTo(Stack $stack, Session $session, Job $job): TheRunTurnedOutToBe
    {
        return $this->workShown($this->gathering->whatBecameOf($stack, $session, $job), $stack, $session);
    }

    /** @param TheMetricsPipeline $reading */
    protected function nowShowing(object $reading): void
    {
        $this->answered = $this->presented($reading);
    }

    /** The pipeline as the screen draws it, with a code drawn for each dashboard's address. */
    protected function presented(TheMetricsPipeline $metrics): TheMetricsAsShown
    {
        $addresses = [];

        foreach ($metrics->dashboards() as $dashboard) {
            $addresses[] = $dashboard->address();
        }

        return new HowTheMetricsRead()->these($metrics, TheCodesDrawn::of($this->encoding, ...$addresses), $this->clock->now());
    }
}
