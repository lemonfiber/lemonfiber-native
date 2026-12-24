<?php

declare(strict_types=1);

namespace Modules\Sdk\Api;

use function array_key_exists;
use function is_array;

use Lemonfiber\Sdk\Envelope\Envelope;
use Lemonfiber\Sdk\Generated\MetricsEnvelope;
use Modules\Kernel\Api\AMetricsDashboard;
use Modules\Kernel\Api\AMetricsTarget;
use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\HowMuchTheMetricsHold;
use Modules\Kernel\Api\TheDashboardsNamed;
use Modules\Kernel\Api\TheMetricsDashboards;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\TheMetricsTargets;
use Modules\Kernel\Api\ThePanelsDrawingNothing;
use Modules\Kernel\Api\TheSeriesMissing;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Kernel\Api\WhoDrawsTheDashboards;
use Modules\Sdk\Api\Fields\MetricsField;
use Modules\Sdk\Internal\InTheOrderSent;
use Modules\Sdk\Internal\ItsProofRead;
use Modules\Sdk\Internal\Optional;
use Modules\Sdk\Internal\Required;
use Modules\Sdk\Internal\TheWord;
use Modules\Sdk\Internal\Wire;

use function trim;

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
            TheWord::in(WhereTheMetricsStand::tryFrom(Required::text($data, WireField::State, TheMetricsAreUnreadable::missing(WireField::State))), WhereTheMetricsStand::Something),
            ItsProofRead::on($data, TheMetricsAreUnreadable::missing(WireField::Proof)),
            Required::flag($data, WireField::Hosted, TheMetricsAreUnreadable::missing(WireField::Hosted)),
            self::targets($data),
            self::dashboards($data),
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
                TheWord::in(WhetherATargetAnswers::tryFrom(Required::text($row, WireField::State, $entry)), WhetherATargetAnswers::Something),
                Optional::instant($row, MetricsField::LastScrape, $entry),
                TheSeriesMissing::of(...Optional::texts($row, WireField::Missing, $entry)),
                Required::count($row, MetricsField::Dropped, $entry),
                Optional::text($row, WireField::Why, $entry),
            );
        }

        return TheMetricsTargets::these(...$targets);
    }

    /** @param array<mixed> $data */
    private static function dashboards(array $data): TheMetricsDashboards
    {
        $dashboards = [];

        foreach (InTheOrderSent::rows(Required::rows($data, MetricsField::Dashboards, TheMetricsAreUnreadable::missing(MetricsField::Dashboards))) as $position => $row) {
            $entry = TheMetricsAreUnreadable::entry(MetricsField::Dashboards, WireField::Name, $position);
            $row = is_array($row) ? $row : throw $entry;
            $dashboards[] = AMetricsDashboard::standing(
                Required::text($row, WireField::Name, $entry),
                Required::text($row, WireField::Title, $entry),
                ThePanelsDrawingNothing::of(...Optional::texts($row, MetricsField::Empty, $entry)),
                Required::flag($row, MetricsField::Drifted, $entry),
                self::address($row, $entry),
            );
        }

        return TheMetricsDashboards::drawnBy(
            self::renderer($data),
            Optional::text($data, MetricsField::Unaddressed, TheMetricsAreUnreadable::missing(MetricsField::Unaddressed)),
            ...$dashboards,
        );
    }

    /**
     * Where the web console draws a dashboard, exactly as the stack sent it, or none where it sent none; a blank one is refused.
     *
     * @param array<mixed> $row
     */
    private static function address(array $row, TheMetricsAreUnreadable $refused): AnAddressToHand
    {
        $address = Optional::text($row, WireField::Address, $refused);

        return match (true) {
            $address === '' => AnAddressToHand::none(),
            trim($address) === '' => throw $refused,
            default => AnAddressToHand::at($address, ''),
        };
    }

    /** @param array<mixed> $data */
    private static function renderer(array $data): WhoDrawsTheDashboards
    {
        if (! array_key_exists(MetricsField::Renderer->value, $data) || $data[MetricsField::Renderer->value] === null) {
            return WhoDrawsTheDashboards::nobody();
        }

        $refused = TheMetricsAreUnreadable::missing(MetricsField::Renderer);
        $renderer = $data[MetricsField::Renderer->value];
        $renderer = is_array($renderer) ? $renderer : throw $refused;

        return WhoDrawsTheDashboards::thePlugin(
            Required::text($renderer, WireField::Service, $refused),
            TheDashboardsNamed::of(...Optional::texts($renderer, MetricsField::Drifted, $refused)),
        );
    }

    /** @param Envelope<mixed> $envelope */
    private static function payload(Envelope $envelope): mixed
    {
        return MetricsEnvelope::in(Wire::checked($envelope))->data;
    }
}
