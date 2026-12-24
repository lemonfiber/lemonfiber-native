<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Design\View\Tone;
use Modules\Kernel\Api\ACleanupPlanId;
use Modules\Kernel\Api\ATitleToCleanUp;
use Modules\Kernel\Api\HowBig;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheCleanup;
use Modules\Kernel\Api\TheFilesCleaned;
use Modules\Kernel\Api\TheTitlesToCleanUp;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatRemovingAFileCameTo;
use Modules\Kernel\Api\WhereCleanupStands;
use Modules\Operator\Internal\ViewModels\ACandidateAsShown;
use Modules\Operator\Internal\ViewModels\AFileCleanedAsShown;
use Modules\Operator\Internal\ViewModels\ASizeAsShown;
use Modules\Operator\Internal\ViewModels\ATitleToCleanUpAsShown;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;
use Modules\Operator\Internal\ViewModels\TheCleanupAsShown;

use function sprintf;

/**
 * Library cleanup, as the cleanup screen draws it.
 */
final readonly class HowCleanupReads
{
    /** This device no longer holds a session for that stack. */
    public function signedOut(): TheCleanupAsShown
    {
        return $this->without(HowTheReadingWent::theSessionEnded());
    }

    /** It did not answer, and this is what the operator met. */
    public function met(Obstacle $why): TheCleanupAsShown
    {
        return $this->without(HowTheReadingWent::somethingStopped($why));
    }

    /** The stack answered where library cleanup stands. */
    public function these(TheCleanup $cleanup, Instant $now): TheCleanupAsShown
    {
        $plan = $cleanup->planning()->plan()->either(
            drawn: fn(ACleanupPlanId $id, Instant $drawn, int $reclaims, TheTitlesToCleanUp $titles): ThePlanAsDrawn => new ThePlanAsDrawn($id->shown(), AgoAsShown::since($drawn, $now), $this->size($reclaims), $this->titles($titles, $now), $titles->isOffered() ? '' : TheWordsForSomethingElse::NOT_OFFERED),
            none: static fn(): ThePlanAsDrawn => new ThePlanAsDrawn('', AgoAsShown::saysNothing(), null, []),
        );
        $applied = $cleanup->applied()->either(
            applied: fn(Instant $at, ACleanupPlanId $plan, TheFilesCleaned $files): TheApplyAsDone => new TheApplyAsDone(AgoAsShown::since($at, $now), $this->cleaned($files)),
            none: static fn(): TheApplyAsDone => new TheApplyAsDone(AgoAsShown::saysNothing(), []),
        );

        return new TheCleanupAsShown(
            went: HowTheReadingWent::itCameBack(),
            stateSaid: $cleanup->stands()->saidOnTheScreen(),
            tone: $this->toneOf($cleanup->stands())->value,
            proof: HowTheAutomationsRead::proof($cleanup->proof(), $now),
            idleDays: $cleanup->idleDays(),
            held: $cleanup->stands() === WhereCleanupStands::Held,
            plan: $plan->id,
            drawn: $plan->drawn,
            reclaims: $plan->reclaims,
            files: $plan->files(),
            titles: $plan->titles,
            nothingMatches: $cleanup->planning()->matchesNothing(),
            applied: $applied->at,
            cleaned: $applied->files,
            refused: $cleanup->planning()->refused(),
            notOffered: $plan->notOffered,
        );
    }

    /** @return list<ATitleToCleanUpAsShown> */
    private function titles(TheTitlesToCleanUp $titles, Instant $now): array
    {
        $shown = [];

        foreach ($titles as $title) {
            $shown[] = new ATitleToCleanUpAsShown($title->title(), $title->isOffered() ? sprintf('cleanup.kind.%s', $title->kind()->value) : TheWordsForSomethingElse::SAID, $title->curator(), $this->candidates($title, $now));
        }

        return $shown;
    }

    /** @return list<ACandidateAsShown> */
    private function candidates(ATitleToCleanUp $title, Instant $now): array
    {
        $shown = [];

        foreach ($title->candidates() as $candidate) {
            $episodes = [];

            foreach ($candidate->episodes() as $episode) {
                $episodes[] = sprintf('S%02dE%02d', $episode->season(), $episode->number());
            }

            $shown[] = new ACandidateAsShown(
                $candidate->path(),
                $this->size($candidate->size()),
                $episodes,
                $candidate->rule()->saidOnTheScreen(),
                AgoAsShown::since($candidate->lastPlayed(), $now),
                $candidate->finished(),
            );
        }

        return $shown;
    }

    /** @return list<AFileCleanedAsShown> */
    private function cleaned(TheFilesCleaned $files): array
    {
        $shown = [];

        foreach ($files as $file) {
            $shown[] = new AFileCleanedAsShown($file->title(), $file->path(), $file->cameTo()->saidOnTheScreen(), $this->toneOfAFile($file->cameTo())->value, $file->why());
        }

        return $shown;
    }

    private function size(int $bytes): ASizeAsShown
    {
        $big = HowBig::of($bytes);

        return new ASizeAsShown(figure: $big->figure, unit: $big->said);
    }

    private function without(HowTheReadingWent $went): TheCleanupAsShown
    {
        return new TheCleanupAsShown(
            went: $went,
            stateSaid: '',
            tone: Tone::Unknown->value,
            proof: null,
            idleDays: 0,
            held: false,
            plan: '',
            drawn: AgoAsShown::saysNothing(),
            reclaims: null,
            files: 0,
            titles: [],
            nothingMatches: false,
            applied: AgoAsShown::saysNothing(),
            cleaned: [],
            refused: '',
        );
    }

    private function toneOf(WhereCleanupStands $stands): Tone
    {
        return match ($stands) {
            WhereCleanupStands::Idle, WhereCleanupStands::DryRun => Tone::Fine,
            WhereCleanupStands::AwaitingConfirmation, WhereCleanupStands::Cleaning, WhereCleanupStands::Held => Tone::Attention,
            WhereCleanupStands::Degraded => Tone::Trouble,
            WhereCleanupStands::Unconfigured, WhereCleanupStands::Something => Tone::Unknown,
        };
    }

    private function toneOfAFile(WhatRemovingAFileCameTo $cameTo): Tone
    {
        return match ($cameTo) {
            WhatRemovingAFileCameTo::Removed => Tone::Fine,
            WhatRemovingAFileCameTo::Kept => Tone::Attention,
            WhatRemovingAFileCameTo::AlreadyGone => Tone::Quiet,
            WhatRemovingAFileCameTo::Something => Tone::Unknown,
        };
    }
}
