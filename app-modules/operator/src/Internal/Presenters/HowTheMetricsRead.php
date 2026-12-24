<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Design\View\Tone;
use Modules\Kernel\Api\HowBig;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheMetricsDashboards;
use Modules\Kernel\Api\TheMetricsPipeline;
use Modules\Kernel\Api\WhereTheMetricsStand;
use Modules\Kernel\Api\WhetherATargetAnswers;
use Modules\Operator\Internal\TheCodesDrawn;
use Modules\Operator\Internal\ViewModels\AMetricsDashboardAsShown;
use Modules\Operator\Internal\ViewModels\AMetricsTargetAsShown;
use Modules\Operator\Internal\ViewModels\ASizeAsShown;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;
use Modules\Operator\Internal\ViewModels\TheMetricsAsShown;
use Modules\Operator\Internal\ViewModels\WhoDrawsTheDashboardsAsShown;

/**
 * The metrics pipeline, as the metrics screen draws it.
 */
final readonly class HowTheMetricsRead
{
    /** This device no longer holds a session for that stack. */
    public function signedOut(): TheMetricsAsShown
    {
        return $this->without(HowTheReadingWent::theSessionEnded());
    }

    /** It did not answer, and this is what the operator met. */
    public function met(Obstacle $why): TheMetricsAsShown
    {
        return $this->without(HowTheReadingWent::somethingStopped($why));
    }

    /** The stack answered where its metrics pipeline stands, with a code drawn for each dashboard's address. */
    public function these(TheMetricsPipeline $metrics, TheCodesDrawn $drawn, Instant $now): TheMetricsAsShown
    {
        $targets = [];

        foreach ($metrics->targets() as $target) {
            $targets[] = new AMetricsTargetAsShown(
                $target->service(),
                $target->answers()->saidOnTheScreen(),
                $this->toneOfATarget($target->answers())->value,
                $target->answers() === WhetherATargetAnswers::Down,
                $target->lastScrape()->either(
                    at: static fn(Instant $then): AgoAsShown => AgoAsShown::since($then, $now),
                    unsaid: static fn(): AgoAsShown => AgoAsShown::saysNothing(),
                ),
                [...$target->missing()],
                $target->dropped(),
                $target->why(),
            );
        }

        $held = $metrics->held();

        return new TheMetricsAsShown(
            HowTheReadingWent::itCameBack(),
            $metrics->stands()->saidOnTheScreen(),
            $this->toneOf($metrics->stands())->value,
            $metrics->stands()->remedyOnTheScreen(),
            HowTheAutomationsRead::proof($metrics->proof(), $now),
            $metrics->isHosted(),
            $targets,
            $this->dashboards($metrics->dashboards(), $drawn),
            new WhoDrawsTheDashboardsAsShown($metrics->dashboards()->renderer()->plugin(), [...$metrics->dashboards()->renderer()->notAsGenerated()]),
            $metrics->dashboards()->whyUnaddressed(),
            $held->keepDays(),
            $this->size($held->bytes()),
            $this->size($held->projectedBytes()),
        );
    }

    /** @return list<AMetricsDashboardAsShown> */
    private function dashboards(TheMetricsDashboards $dashboards, TheCodesDrawn $drawn): array
    {
        $shown = [];

        foreach ($dashboards as $dashboard) {
            $empty = [...$dashboard->empty()];
            $shown[] = new AMetricsDashboardAsShown(
                name: $dashboard->name(),
                title: $dashboard->title(),
                empty: $empty,
                changedByHand: $dashboard->wasChangedByHand(),
                tone: ($dashboard->wasChangedByHand() || $empty !== [] ? Tone::Attention : Tone::Fine)->value,
                address: $dashboard->address()->url(),
                squares: new HowACodeReads()->squares($drawn->for($dashboard->address())),
            );
        }

        return $shown;
    }

    private function size(int $bytes): ASizeAsShown
    {
        $big = HowBig::of($bytes);

        return new ASizeAsShown(figure: $big->figure, unit: $big->said);
    }

    private function without(HowTheReadingWent $went): TheMetricsAsShown
    {
        return new TheMetricsAsShown($went, '', Tone::Unknown->value, '', proof: null, hosted: false, targets: [], dashboards: [], renderer: new WhoDrawsTheDashboardsAsShown('', []), unaddressed: '', keepDays: 0, held: null, projected: null);
    }

    private function toneOf(WhereTheMetricsStand $stands): Tone
    {
        return match ($stands) {
            WhereTheMetricsStand::Healthy => Tone::Fine,
            WhereTheMetricsStand::Partial => Tone::Attention,
            WhereTheMetricsStand::Stale, WhereTheMetricsStand::UnconfiguredStore => Tone::Trouble,
            WhereTheMetricsStand::Unconfigured => Tone::Unknown,
            WhereTheMetricsStand::Something => Tone::Unknown,
        };
    }

    private function toneOfATarget(WhetherATargetAnswers $answers): Tone
    {
        return match ($answers) {
            WhetherATargetAnswers::Up => Tone::Fine,
            WhetherATargetAnswers::Down => Tone::Trouble,
            WhetherATargetAnswers::Unmonitored => Tone::Quiet,
            WhetherATargetAnswers::Something => Tone::Unknown,
        };
    }
}
