<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\UnexpectedKind;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Lemonfiber\Sdk\Generated\MetricsProveAction;
use Lemonfiber\Sdk\Generated\MetricsRegenerateAction;
use Modules\Kernel\Api\Entropy;
use Modules\Kernel\Api\GatheringMetrics;
use Modules\Kernel\Api\InstantIsBeforeTheEpoch;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheMetricsSay;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\TheWorkAsked;
use Modules\Sdk\Internal\WhatARefusalMeant;
use Modules\Sdk\Internal\WhoseYes;

/**
 * The one place this application asks a stack how its metrics pipeline stands, writes its scrape targets and dashboards again through `metrics-regenerate` and proves it through `metrics-prove`.
 */
final readonly class MetricsPipelines implements GatheringMetrics
{
    public function __construct(private Clients $clients, private Entropy $entropy) {}

    public function metrics(Stack $stack, Session $session): WhatTheMetricsSay
    {
        $client = GatedClient::of($this->clients, $stack, $session);

        try {
            return WhatTheMetricsSay::said(TheMetricsPipelineRead::in($client->read(Api::METRICS_ENDPOINT)));
        } catch (CertificateWasRefused|RequestFailed $why) {
            return WhatTheMetricsSay::met(WhatARefusalMeant::obstacle($why));
        } catch (ApiVersionMismatch|Unreachable|TheStackDoesNotOfferIt|UnreadableResponse|UnexpectedKind|TheMetricsAreUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatTheMetricsSay::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    /**
     * @return WhatBecameOfTheWork<TheMetricsPipeline>
     */
    public function regenerate(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new MetricsRegenerateAction());
    }

    /**
     * @return WhatBecameOfTheWork<TheMetricsPipeline>
     */
    public function prove(Stack $stack, Session $session): WhatBecameOfTheWork
    {
        return $this->work()->sent($stack, $session, WhoseYes::APersons, new MetricsProveAction());
    }

    /**
     * @return WhatBecameOfTheWork<TheMetricsPipeline>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        try {
            return $this->work()->followed($stack, $session, $job, static fn(Envelope $envelope): TheMetricsPipeline => TheMetricsPipelineRead::in($envelope));
        } catch (TheMetricsAreUnreadable|InstantIsBeforeTheEpoch $why) {
            return WhatBecameOfTheWork::met($this->clients->whatStoodInTheWay($stack, $why));
        }
    }

    private function work(): TheWorkAsked
    {
        return new TheWorkAsked($this->clients, $this->entropy);
    }
}
