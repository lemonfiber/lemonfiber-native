<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AChangeAndWhy;
use Modules\Kernel\Api\AChangePutBack;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ARunPutBack;
use Modules\Kernel\Api\ARunToPutBack;
use Modules\Kernel\Api\ChangesAndWhy;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheCredentialGrants;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhenItWasMade;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\TheNamesOfYours;
use Modules\Operator\Internal\ViewModels\AChangeAndWhyAsShown;
use Modules\Operator\Internal\ViewModels\AChangeGoneBackAsShown;
use Modules\Operator\Internal\ViewModels\AGrantAsShown;
use Modules\Operator\Internal\ViewModels\ARefusalAsShown;
use Modules\Operator\Internal\ViewModels\HowPuttingARunBackWent;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;
use Modules\Operator\Internal\ViewModels\WhatPuttingARunBackWouldShow;
use Modules\Operator\Internal\ViewModels\WhereTheWorkStands;

/**
 * Putting a run back, as the template draws it: the record's rows first, and
 * what became of the yes after.
 *
 * Two families of method for two values, so what the record says would go
 * and what the stack says went never share a model. `F2` — data in, view
 * model out, with the moment ages are measured against handed in.
 */
final readonly class HowARunBackReads
{
    /** The record's rows for the run, which are what is agreed to. */
    public function shown(ARunToPutBack $run, Instant $now): WhatPuttingARunBackWouldShow
    {
        $rows = [];

        foreach ($run as $change) {
            $rows[] = new HowARecordedChangeReads()->in($change, $now);
        }

        $when = $run->when(
            made: static fn(WhenItWasMade $made): AgoAsShown => $made->either(
                at: static fn(Instant $at): AgoAsShown => AgoAsShown::since($at, $now),
                unreadable: AgoAsShown::undated(...),
            ),
            nowhere: AgoAsShown::saysNothing(...),
        );

        return new WhatPuttingARunBackWouldShow(
            went: HowTheReadingWent::itCameBack(),
            namesARun: true,
            isOnTheRecord: $rows !== [],
            goesBack: $run->goesBack(),
            whenSaid: $when->said,
            whenCount: $when->count,
            alongside: $run->alongside(),
            changes: $rows,
            notOffered: $run->needsAnUpdate() ? TheWordsForSomethingElse::NOT_OFFERED : '',
            isRehearsedFirst: $run->undoesAnUpdate(),
        );
    }

    /** The record could not be read, and this is what stood in the way. */
    public function notShown(Obstacle $why): WhatPuttingARunBackWouldShow
    {
        return $this->nothingShown(HowTheReadingWent::somethingStopped($why));
    }

    /** This device no longer holds a session for the stack, so nothing was asked. */
    public function notAsked(): WhatPuttingARunBackWouldShow
    {
        return $this->nothingShown(HowTheReadingWent::theSessionEnded());
    }

    /** The screen was opened naming no run, so there is nothing to ask about. */
    public function namesNoRun(): WhatPuttingARunBackWouldShow
    {
        return $this->nothingShown(HowTheReadingWent::itCameBack(), namesARun: false);
    }

    /** The stack is still putting it back. */
    public function running(): HowPuttingARunBackWent
    {
        return $this->following(WhereTheWorkStands::running());
    }

    /** The stack has no outcome for it any more, which is not the same as it failing. */
    public function ended(?WhyTheWorkEnded $why): HowPuttingARunBackWent
    {
        return $this->following(WhereTheWorkStands::ended($why));
    }

    /** Putting it back, or asking after it, met this instead. */
    public function met(Obstacle $why): HowPuttingARunBackWent
    {
        return $this->following(WhereTheWorkStands::met($why));
    }

    /** The stack answered and would not put the run back, and this is what it said and named. */
    public function refused(ARefusalInItsWords $why): HowPuttingARunBackWent
    {
        return $this->following(WhereTheWorkStands::answered(), refused: new HowARefusalReads()->inItsWords($why));
    }

    /** This device no longer holds a session for the stack it was put back on. */
    public function signedOut(): HowPuttingARunBackWent
    {
        return $this->following(WhereTheWorkStands::signedOut());
    }

    /** That report, with each update of a plugin it undid, or would, against the moment ages are measured from. */
    public function report(ARunPutBack $report, TheNamesOfYours $names, Instant $now): HowPuttingARunBackWent
    {
        $updates = HowAnUpdateUndoneReads::told($report->rehearsed())->these($report->updatesUndone(), $now);

        return $this->done($report, $names)->undoing(...$updates);
    }

    /** The stack's report of what putting it back came to, with a grant of the operator's own named by `$names`. */
    public function done(ARunPutBack $report, TheNamesOfYours $names): HowPuttingARunBackWent
    {
        $reversed = [];

        foreach ($report->reversed() as $change) {
            $reversed[] = $this->goneBack($change);
        }

        $rehearsed = $report->rehearsed() === WhetherItWasRehearsed::Rehearsed;
        $headline = match (true) {
            $rehearsed && $report->leftNothing() => 'stacks.run_back.would.all',
            $rehearsed => 'stacks.run_back.would.not_all',
            $report->leftNothing() => 'stacks.run_back.did.all',
            default => 'stacks.run_back.did.not_all',
        };

        return new HowPuttingARunBackWent(
            stands: WhereTheWorkStands::answered(),
            hasReport: true,
            rehearsed: $rehearsed,
            leftNothing: $report->leftNothing(),
            headline: $headline,
            reversedSaid: $rehearsed ? 'stacks.run_back.would.reversed' : 'stacks.run_back.did.reversed',
            noneReversed: $rehearsed ? 'stacks.run_back.would.none_reversed' : 'stacks.run_back.did.none_reversed',
            reversed: $reversed,
            left: $this->saidOf($report->left()),
            noted: $this->saidOf($report->noted()),
            endedSaid: $rehearsed ? 'stacks.run_back.would.ended' : 'stacks.run_back.did.ended',
            ended: new HowGrantsEndedRead($names)->ended($report->ended()),
            givenSaid: $rehearsed ? 'stacks.run_back.would.given' : 'stacks.run_back.did.given',
            given: $this->givenAgain($report->given(), $names),
            refused: null,
        );
    }

    /**
     * Each grant going back gave again, on its own: when it was first approved is not what putting changes back did.
     *
     * @return list<AGrantAsShown>
     */
    private function givenAgain(TheCredentialGrants $given, TheNamesOfYours $names): array
    {
        $shown = [];

        foreach ($given as $grant) {
            $shown[] = new HowAGrantReads($names)->onItsOwn($grant);
        }

        return $shown;
    }

    /** One change that went back, with the key for what going back did. */
    private function goneBack(AChangePutBack $change): AChangeGoneBackAsShown
    {
        return new AChangeGoneBackAsShown(target: $change->target(), doesSaid: $change->does()->saidOnTheScreen());
    }

    /**
     * Each change of one list, with what is said of it.
     *
     * @return list<AChangeAndWhyAsShown>
     */
    private function saidOf(ChangesAndWhy $changes): array
    {
        $shown = [];

        foreach ($changes as $change) {
            $shown[] = $this->said($change);
        }

        return $shown;
    }

    /** One change, and what is said of it. */
    private function said(AChangeAndWhy $change): AChangeAndWhyAsShown
    {
        return new AChangeAndWhyAsShown(target: $change->target(), because: $change->because());
    }

    /** A record that did not come back, or a run it could not be asked about, with nothing in it. */
    private function nothingShown(HowTheReadingWent $went, bool $namesARun = true): WhatPuttingARunBackWouldShow
    {
        return new WhatPuttingARunBackWouldShow(
            went: $went,
            namesARun: $namesARun,
            isOnTheRecord: false,
            goesBack: false,
            whenSaid: '',
            whenCount: 0,
            alongside: 0,
            changes: [],
        );
    }

    /** A state with no report to draw. */
    private function following(
        WhereTheWorkStands $stands,
        ?ARefusalAsShown $refused = null,
    ): HowPuttingARunBackWent {
        return new HowPuttingARunBackWent(
            stands: $stands,
            hasReport: false,
            rehearsed: false,
            leftNothing: false,
            headline: '',
            reversedSaid: '',
            noneReversed: '',
            reversed: [],
            left: [],
            noted: [],
            endedSaid: '',
            ended: [],
            givenSaid: '',
            given: [],
            refused: $refused,
        );
    }
}
