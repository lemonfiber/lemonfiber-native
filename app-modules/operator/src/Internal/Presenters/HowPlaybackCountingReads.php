<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use function intdiv;

use Modules\Design\View\Tone;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\SecondsIn;
use Modules\Kernel\Api\ThePlaybackCounted;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WherePlaybackCountingStands;
use Modules\Operator\Internal\ViewModels\ADayOfPlaybackAsShown;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;
use Modules\Operator\Internal\ViewModels\PlaybackCountingAsShown;

/**
 * Counting what is played, as the playback screen draws it.
 */
final readonly class HowPlaybackCountingReads
{
    /** This device no longer holds a session for that stack. */
    public function signedOut(): PlaybackCountingAsShown
    {
        return $this->without(HowTheReadingWent::theSessionEnded());
    }

    /** It did not answer, and this is what the operator met. */
    public function met(Obstacle $why): PlaybackCountingAsShown
    {
        return $this->without(HowTheReadingWent::somethingStopped($why));
    }

    /** The stack answered where counting what is played stands. */
    public function these(ThePlaybackCounted $counted, Instant $now): PlaybackCountingAsShown
    {
        $days = [];

        foreach ($counted->days() as $day) {
            $days[] = new ADayOfPlaybackAsShown($day->day(), $day->plays(), intdiv($day->seconds(), SecondsIn::AMinute->value));
        }

        $backfill = $counted->backfill();

        return new PlaybackCountingAsShown(
            HowTheReadingWent::itCameBack(),
            $counted->stands()->saidOnTheScreen(),
            $this->toneOf($counted->stands())->value,
            $counted->heard()->isHosted(),
            HowTheAutomationsRead::proof($counted->proof(), $now),
            $counted->heard()->isStale(),
            $this->ago($counted->heard()->lastHeard(), $now),
            $counted->keepDays(),
            $backfill->reporting()->saidOnTheScreen(),
            $backfill->wasAsked(),
            $backfill->isDone(),
            $this->ago($backfill->horizon(), $now),
            $this->ago($backfill->reached(), $now),
            $days,
        );
    }

    private function ago(WhenItSays $when, Instant $now): AgoAsShown
    {
        return $when->either(
            at: static fn(Instant $then): AgoAsShown => AgoAsShown::since($then, $now),
            unsaid: static fn(): AgoAsShown => AgoAsShown::saysNothing(),
        );
    }

    private function without(HowTheReadingWent $went): PlaybackCountingAsShown
    {
        return new PlaybackCountingAsShown(
            $went,
            '',
            Tone::Unknown->value,
            hosted: false,
            proof: null,
            stale: false,
            lastHeard: AgoAsShown::saysNothing(),
            keepDays: 0,
            reportingSaid: '',
            backfillAsked: false,
            backfillDone: false,
            horizon: AgoAsShown::saysNothing(),
            reached: AgoAsShown::saysNothing(),
            days: [],
        );
    }

    private function toneOf(WherePlaybackCountingStands $stands): Tone
    {
        return match ($stands) {
            WherePlaybackCountingStands::Ingesting, WherePlaybackCountingStands::Backfilled => Tone::Fine,
            WherePlaybackCountingStands::ForwardOnly => Tone::Quiet,
            WherePlaybackCountingStands::Verifying => Tone::Attention,
            WherePlaybackCountingStands::Degraded => Tone::Trouble,
            WherePlaybackCountingStands::Unconfigured => Tone::Unknown,
            WherePlaybackCountingStands::Something => Tone::Unknown,
        };
    }
}
