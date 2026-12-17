<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\MetricsEnvelope;
use Modules\Kernel\Api\AMetricsTarget;
use Modules\Kernel\Api\HowMuchTheMetricsHold;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\TheMetricsTargets;
use Modules\Kernel\Api\TheSeriesMissing;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Sdk\Api\Fields\MetricsField;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\Wire;

/**
 * The `metrics` envelope, as the metrics pipeline.
 */
final readonly class TheMetricsPipelineRead
{
    /**
     * The metrics pipeline as the stack answered it; anything unreadable, an unknown state included, is refused.
     *
     * @param Envelope<mixed> $envelope the `metrics` envelope, as the client returned it
     */
    public static function in(Envelope $envelope): TheMetricsPipeline
    {
        $data = self::payload($envelope);

        if (! is_array($data)) {
            throw TheMetricsAreUnreadable::missing(WireField::Data);
        }

        return TheMetricsPipeline::reported(
            WhereTheMetricsStand::tryFrom(Required::text($data, WireField::State, TheMetricsAreUnreadable::missing(WireField::State)))
                ?? throw TheMetricsAreUnreadable::missing(WireField::State),
            Required::flag($data, WireField::Hosted, TheMetricsAreUnreadable::missing(WireField::Hosted)),
            self::targets($data),
            HowMuchTheMetricsHold::of(
                Required::count($data, WireNumber::KeepDays, TheMetricsAreUnreadable::missing(WireNumber::KeepDays)),
                Required::count($data, WireNumber::Bytes, TheMetricsAreUnreadable::missing(WireNumber::Bytes)),
                Required::count($data, MetricsField::ProjectedBytes, TheMetricsAreUnreadable::missing(MetricsField::ProjectedBytes)),
            ),
            Required::flag($data, WireField::Rehearsed, TheMetricsAreUnreadable::missing(WireField::Rehearsed)),
        );
    }

    /** @param array<mixed> $data */
    private static function targets(array $data): TheMetricsTargets
    {
        $targets = [];

        foreach (InTheOrderSent::rows(Required::rows($data, WireField::Targets, TheMetricsAreUnreadable::missing(WireField::Targets))) as $position => $row) {
            $entry = TheMetricsAreUnreadable::entry(WireField::Targets, WireField::Service, $position);
            $row = is_array($row) ? $row : throw $entry;
            $targets[] = AMetricsTarget::scraped(
                Required::text($row, WireField::Service, $entry),
                WhetherATargetAnswers::tryFrom(Required::text($row, WireField::State, $entry)) ?? throw $entry,
                Optional::instant($row, MetricsField::LastScrape, $entry),
                TheSeriesMissing::of(...Optional::texts($row, WireField::Missing, $entry)),
                Required::count($row, MetricsField::Dropped, $entry),
                Optional::text($row, WireField::Why, $entry),
            );
        }

        return TheMetricsTargets::these(...$targets);
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return MetricsEnvelope::in(Wire::checked($envelope))->data;
    }
}
