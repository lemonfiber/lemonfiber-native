<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Exception\ApiVersionMismatch;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\RequestFailed;
use Lemonfiber\Sdk\Exception\UnexpectedKind;
use Lemonfiber\Sdk\Exception\Unreachable;
use Lemonfiber\Sdk\Exception\UnreadableResponse;
use Modules\Kernel\Api\InstantIsBeforeTheEpoch;
use Modules\Kernel\Api\ReadingTheMetrics;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatTheMetricsSay;
use Modules\Sdk\Internal\GatedClient;
use Modules\Sdk\Internal\WhatARefusalMeant;

/**
 * The one place this application asks a stack how its metrics pipeline stands.
 */
final readonly class MetricsPipelines implements ReadingTheMetrics
{
    public function __construct(private Clients $clients) {}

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
}
