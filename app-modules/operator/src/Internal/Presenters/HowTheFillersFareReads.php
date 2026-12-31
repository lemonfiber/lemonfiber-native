<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\ACapabilityLeftContested;
use Modules\Kernel\Api\ACapabilityStillFilled;
use Modules\Kernel\Api\TheCapabilitiesStillFilled;
use Modules\Kernel\Api\TheContestsLeft;
use Modules\Kernel\Api\WhetherAFillerRuns;
use Modules\Operator\Internal\ViewModels\ACapabilityStillFilledAsShown;
use Modules\Operator\Internal\ViewModels\AContestAsShown;
use Modules\Operator\Internal\ViewModels\ALineToSay;

/** Which service goes on doing what once a plugin is installed, as the lines a screen draws. */
final readonly class HowTheFillersFareReads
{
    /** @return list<AContestAsShown> */
    public function contests(TheContestsLeft $contests, bool $isAReading): array
    {
        $shown = [];

        foreach ($contests as $contest) {
            $claimants = [];

            foreach ($contest->claimants() as $claimant) {
                $claimants[] = $claimant;
            }

            $shown[] = new AContestAsShown(
                capability: $contest->capability(),
                by: $contest->by(),
                fares: $contest->now() === '' ? null : new ALineToSay($this->faring($contest, $isAReading), ['now' => $contest->now()]),
                reachesNothing: $contest->by() !== '' && ! $contest->goesOn(),
                claimants: $claimants,
            );
        }

        return $shown;
    }

    /** @return list<ACapabilityStillFilledAsShown> */
    public function stillFilled(TheCapabilitiesStillFilled $filled): array
    {
        $shown = [];

        foreach ($filled as $one) {
            $shown[] = new ACapabilityStillFilledAsShown(
                capability: $one->capability()->named(),
                said: new ALineToSay('plugins.goes_on_doing', ['filler' => $one->filler(), 'candidate' => $one->candidate()]),
                runs: $this->running($one),
            );
        }

        return $shown;
    }

    /** The words for what becomes of the service that fills a contested capability. */
    private function faring(ACapabilityLeftContested $contest, bool $isAReading): string
    {
        if ($contest->goesOn()) {
            return 'plugins.goes_on_as_told';
        }

        return $isAReading ? 'plugins.stops_being_asked' : 'plugins.is_no_longer_asked';
    }

    /** What is said of whether the one that fills it runs, which is nothing where it does. */
    private function running(ACapabilityStillFilled $one): ?ALineToSay
    {
        return match ($one->runs()) {
            WhetherAFillerRuns::Runs => null,
            WhetherAFillerRuns::DoesNotRun => new ALineToSay('plugins.filler_not_running', ['filler' => $one->filler(), 'candidate' => $one->candidate()]),
            WhetherAFillerRuns::NotSaid => new ALineToSay('plugins.filler_not_said', ['filler' => $one->filler()]),
        };
    }
}
