<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\GatheringMetrics;
use Modules\Kernel\Api\HearingTheJobs;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Operator\Internal\AwaitsAnOutcome;
use Modules\Operator\Internal\GathersTheMetricsAgain;
use Modules\Operator\Internal\LooksAgainWhileOpen;
use Modules\Operator\Internal\NamesTheWordsItDraws;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\Presenters\HowTheMetricsRead;
use Modules\Operator\Internal\ViewModels\TheMetricsAsShown;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * The metrics pipeline: where it stands and what to do about it, its proof, each service answering, down or not watched, each dashboard and what draws them, and the store's size against the days it keeps, with writing the targets and dashboards again and the proof offered, to the operator alone.
 */
#[Lazy]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class HowTheMetricsAreGathered extends NativeComponent implements AwaitsAnOutcome
{
    use WritesItsTaps;
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use DrawsItsTemplate;
    use LooksAgainWhileOpen;
    use NamesTheWordsItDraws;
    use GathersTheMetricsAgain, FindsItsWayAround {
        GathersTheMetricsAgain::letGoOfWhatElseItHears insteadof FindsItsWayAround;
    }

    public const string TEMPLATE = 'operator::how-the-metrics-are-gathered';

    /** The metrics pipeline, once the frame has asked or writing it again or a proof has answered. */
    public ?TheMetricsAsShown $answered = null;

    public function __construct(
        private readonly GatheringMetrics $gathering,
        private readonly SecureStorage $storage,
        private readonly Clock $clock,
        protected readonly TheWayAround $around,
        protected readonly TheAppsSettings $settings,
        protected readonly WhatItListensWith $listening,
        protected readonly HearingTheJobs $hearingTheJobs,
    ) {}

    /** Let go of the reading, so the next frame takes it again. */
    public function again(): void
    {
        $this->answered = null;
    }

    /** The metrics pipeline, asked once. */
    public function answer(): TheMetricsAsShown
    {
        if (! $this->answered instanceof TheMetricsAsShown) {
            $stack = $this->stack();
            $this->answered = $this->storage->resume($stack->id())->either(
                held: fn(Session $session): TheMetricsAsShown => $this->gathering->metrics($stack, $session)->either(
                    said: fn(TheMetricsPipeline $metrics): TheMetricsAsShown => new HowTheMetricsRead()->these($metrics, $this->clock->now()),
                    met: $this->lettingGoIfRefused($stack, $session, new HowTheMetricsRead()->met(...)),
                ),
                notHeld: static fn(): TheMetricsAsShown => new HowTheMetricsRead()->signedOut(),
            );
        }

        return $this->answered;
    }
}
