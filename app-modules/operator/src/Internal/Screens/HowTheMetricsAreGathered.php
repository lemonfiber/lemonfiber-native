<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\ReadingTheMetrics;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Operator\Internal\LooksAgainWhileOpen;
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
 * The metrics pipeline: where it stands and what to do about it, each service answering, down or not watched, and the store's size against the days it keeps, to the operator alone.
 */
#[Lazy]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class HowTheMetricsAreGathered extends NativeComponent
{
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use DrawsItsTemplate;
    use FindsItsWayAround;
    use LooksAgainWhileOpen;

    public const string TEMPLATE = 'operator::how-the-metrics-are-gathered';

    /** The metrics pipeline, once the frame has asked. */
    public ?TheMetricsAsShown $answered = null;

    public function __construct(
        private readonly ReadingTheMetrics $reading,
        private readonly SecureStorage $storage,
        private readonly Clock $clock,
        protected readonly TheWayAround $around,
        protected readonly TheAppsSettings $settings,
        protected readonly WhatItListensWith $listening,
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
                held: fn(Session $session): TheMetricsAsShown => $this->reading->metrics($stack, $session)->either(
                    said: fn(TheMetricsPipeline $metrics): TheMetricsAsShown => new HowTheMetricsRead()->these($metrics, $this->clock->now()),
                    met: $this->lettingGoIfRefused($stack, $session, new HowTheMetricsRead()->met(...)),
                ),
                notHeld: static fn(): TheMetricsAsShown => new HowTheMetricsRead()->signedOut(),
            );
        }

        return $this->answered;
    }
}
