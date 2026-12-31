<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Closure;
use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\AFormatChoiceMade;
use Modules\Kernel\Api\AnUpgradeDescribed;
use Modules\Kernel\Api\APresetToChoose;
use Modules\Kernel\Api\AReviewedChoice;
use Modules\Kernel\Api\ChoosingQuality;
use Modules\Kernel\Api\Concealed;
use Modules\Kernel\Api\HearingTheJobs;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\TheQualityChosen;
use Modules\Kernel\Api\TheUpgrade;
use Modules\Kernel\Api\UpgradingTheLibrary;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Kernel\Api\WhatTheChoiceCameTo;
use Modules\Kernel\Api\WhatTheUpgradeCameTo;
use Modules\Operator\Internal\AwaitsAnOutcome;
use Modules\Operator\Internal\ChoosesFromTheStacksWords;
use Modules\Operator\Internal\FollowsOneJobAtATime;
use Modules\Operator\Internal\NamesTheWordsItDraws;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\Presenters\HowAFormatIsCarried;
use Modules\Operator\Internal\Presenters\HowAnUpgradeReads;
use Modules\Operator\Internal\Presenters\HowTheQualityReads;
use Modules\Operator\Internal\ViewModels\AFormatChoiceAsShown;
use Modules\Operator\Internal\ViewModels\HowTheFormatIsGoing;
use Modules\Operator\Internal\ViewModels\TheQualityTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\TheUpgradeTurnedOutToBe;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

use function trim;

/**
 * How good this machine's media should be: what is in force, choosing, and upgrading what is already here.
 *
 * **Every preset is the stack's word.** The screen holds no list of presets,
 * formats or kinds of media: what is drawn is what came back, and what is
 * chosen is tapped out of what it offered, which the stack takes or refuses.
 *
 * **Seeing is never agreeing.** Choosing asks what the choice would come to and
 * writes nothing. Agreeing is a tap on {@see agree()}, which carries the
 * {@see AReviewedChoice} only that review made. An upgrade is described first
 * and carried out by a second tap on {@see upgrade()}, which carries the
 * {@see AnUpgradeDescribed} only a description made.
 *
 * A format for music is carried to its service, which the stack takes on as a
 * job; it is followed here to its end, and no other choice is made meanwhile.
 *
 * Putting a preset back over a hand-edited configuration is not offered: its
 * whole effect is overwriting what the operator changed.
 *
 * `Concealed` for the reason every stack-facing screen here is.
 */
#[Lazy]
#[Concealed]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class ChoosingHowGood extends NativeComponent implements AwaitsAnOutcome
{
    use NamesTheWordsItDraws;
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use ChoosesFromTheStacksWords;
    use WritesItsTaps;
    use DrawsItsTemplate;
    /** @use FollowsOneJobAtATime<HowTheFormatIsGoing> */
    use FollowsOneJobAtATime, FindsItsWayAround {
        FollowsOneJobAtATime::letGoOfWhatElseItHears insteadof FindsItsWayAround;
    }

    public const string TEMPLATE = 'operator::choosing-how-good';

    /** What is in force, once the frame has asked or a choice came back. */
    public ?TheQualityTurnedOutToBe $answered = null;

    /** What choosing a format for music did, where that is what came back. */
    public ?AFormatChoiceAsShown $music = null;

    /** The choice last asked about, which an answer to its job is of. */
    public ?APresetToChoose $asked = null;

    /** The choice the stack reviewed, while it waits on the operator's yes. */
    public ?AReviewedChoice $reviewed = null;

    /** What upgrading came to, once it was asked about. */
    public ?TheUpgradeTurnedOutToBe $upgrading = null;

    /** The upgrade the stack described, while it waits on the operator's yes. */
    public ?AnUpgradeDescribed $described = null;

    public function __construct(
        private readonly ChoosingQuality $choosing,
        private readonly UpgradingTheLibrary $upgrades,
        private readonly SecureStorage $storage,
        protected readonly TheWayAround $around,
        protected readonly TheAppsSettings $settings,
        protected readonly WhatItListensWith $listening,
        protected readonly HearingTheJobs $hearingTheJobs,
    ) {}

    /**
     * Ask the machine again, and forget every answer and every yes on offer.
     *
     * A yes is forgotten with the answer it was about, so none can be given
     * against a screen that is no longer showing what it was built from. A
     * format being carried to its service is still followed.
     */
    public function again(): void
    {
        $this->answered = null;
        $this->music = null;
        $this->reviewed = null;
        $this->upgrading = null;
        $this->described = null;
    }

    /**
     * Ask what choosing what was tapped would come to, choosing nothing.
     *
     * Nothing tapped is nothing asked, rather than a blank the stack would refuse.
     */
    public function choose(): void
    {
        if (trim($this->preset) === '' || $this->awaitsAnOutcome()) {
            return;
        }

        $asked = APresetToChoose::named($this->preset, $this->kind);
        $this->asked = $asked;
        $reads = new HowTheQualityReads();

        $this->chose(
            static fn(ChoosingQuality $choosing, Stack $stack, Session $session): WhatTheChoiceCameTo => $choosing->wouldBe($stack, $session, $asked),
            $reads->this(...),
            $reads->music(...),
        );
    }

    /** Choose what was reviewed. */
    public function agree(): void
    {
        $agreed = $this->reviewed;

        if (! $agreed instanceof AReviewedChoice || $this->awaitsAnOutcome()) {
            return;
        }

        $reads = new HowTheQualityReads();

        $this->chose(
            static fn(ChoosingQuality $choosing, Stack $stack, Session $session): WhatTheChoiceCameTo => $choosing->agreedTo($stack, $session, $agreed),
            $reads->afterAYes(...),
            $reads->musicAfterAYes(...),
        );
    }

    /** Ask what upgrading what is already here would come to, fetching nothing. */
    public function describe(): void
    {
        $this->upgraded(static fn(UpgradingTheLibrary $upgrades, Stack $stack, Session $session): WhatTheUpgradeCameTo
            => $upgrades->whatItWouldComeTo($stack, $session));
    }

    /** Carry out the upgrade that was described. */
    public function upgrade(): void
    {
        $described = $this->described;

        if (! $described instanceof AnUpgradeDescribed) {
            return;
        }

        $this->upgraded(static fn(UpgradingTheLibrary $upgrades, Stack $stack, Session $session): WhatTheUpgradeCameTo
            => $upgrades->upgrade($stack, $session, $described));
    }

    /** Whether a reviewed choice waits on the operator's yes. */
    public function mayAgree(): bool
    {
        return $this->reviewed instanceof AReviewedChoice;
    }

    /** Whether a described upgrade waits on the operator's yes. */
    public function mayUpgrade(): bool
    {
        return $this->described instanceof AnUpgradeDescribed;
    }

    /** Where carrying a format to the music service got to, asked once per frame. */
    public function howTheFormatIsGoing(): HowTheFormatIsGoing
    {
        return $this->whatBecameOfTheJob();
    }

    /**
     * What is in force, asked once per frame.
     *
     * Asked after where a format being carried to its service got to, so one
     * just recorded is read in the same frame that says so.
     */
    public function answer(): TheQualityTurnedOutToBe
    {
        $this->howTheFormatIsGoing();

        return $this->answered ??= $this->ask();
    }

    protected function whatTheJobCameTo(Stack $stack, Session $session, Job $job): HowTheFormatIsGoing
    {
        $reads = new HowAFormatIsCarried();

        return $this->choosing->whatBecameOf($stack, $session, $job)->either(
            stillRunning: $reads->underway(...),
            done: function (AFormatChoiceMade $made) use ($reads): HowTheFormatIsGoing {
                $this->isOf($made);
                $this->music = new HowTheQualityReads()->musicAfterAYes($made);
                $this->answered = null;

                return $reads->answered();
            },
            ended: $reads->ended(...),
            met: $this->lettingGoIfRefused($stack, $session, $reads->met(...)),
            moved: $reads->moved(...),
        );
    }

    protected function whileNoJobIsFollowed(): HowTheFormatIsGoing
    {
        return new HowAFormatIsCarried()->nothing();
    }

    protected function withNoSessionHeld(): HowTheFormatIsGoing
    {
        return new HowAFormatIsCarried()->signedOut();
    }

    /**
     * The one path to the stack that choosing and agreeing take.
     *
     * The yes on offer is let go of first, so none is given twice; an answer
     * that takes one puts its own in its place.
     *
     * @param Closure(ChoosingQuality, Stack, Session): WhatTheChoiceCameTo $asking
     * @param Closure(TheQualityChosen): TheQualityTurnedOutToBe            $inForce
     * @param Closure(AFormatChoiceMade): AFormatChoiceAsShown              $forMusic
     */
    private function chose(Closure $asking, Closure $inForce, Closure $forMusic): void
    {
        $stack = $this->stack();
        $this->reviewed = null;
        $this->music = null;
        $this->forget();

        $this->answered = $this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheQualityTurnedOutToBe => $asking($this->choosing, $stack, $session)->either(
                inForce: function (TheQualityChosen $chosen) use ($inForce): TheQualityTurnedOutToBe {
                    $this->isOf($chosen);

                    return $inForce($chosen);
                },
                // The music answer carries the format and not the rest of what
                // is in force, so the listing is asked for afresh.
                forMusic: function (AFormatChoiceMade $made) use ($forMusic): TheQualityTurnedOutToBe {
                    $this->isOf($made);
                    $this->music = $forMusic($made);

                    return $this->ask();
                },
                underway: function (Job $job): TheQualityTurnedOutToBe {
                    $this->follow($job);

                    return $this->ask();
                },
                met: $this->lettingGoIfRefused($stack, $session, new HowTheQualityReads()->met(...)),
            ),
            notHeld: static fn(): TheQualityTurnedOutToBe => new HowTheQualityReads()->signedOut(),
        );
    }

    /** Hold this answer to the choice last asked about for a yes, where it takes one. */
    private function isOf(TheQualityChosen|AFormatChoiceMade $answered): void
    {
        $this->reviewed = $this->asked instanceof APresetToChoose && $answered->takesAYes() ? AReviewedChoice::having($this->asked, $answered) : null;
    }

    /**
     * The one path to the stack that describing and upgrading take.
     *
     * @param Closure(UpgradingTheLibrary, Stack, Session): WhatTheUpgradeCameTo $asking
     */
    private function upgraded(Closure $asking): void
    {
        $stack = $this->stack();
        $this->described = null;

        $this->upgrading = $this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheUpgradeTurnedOutToBe => $asking($this->upgrades, $stack, $session)->either(
                said: function (TheUpgrade $upgrade): TheUpgradeTurnedOutToBe {
                    if (! $upgrade->wasCarriedOut()) {
                        $this->described = AnUpgradeDescribed::by($upgrade);
                    }

                    return new HowAnUpgradeReads()->this($upgrade);
                },
                met: $this->lettingGoIfRefused($stack, $session, new HowAnUpgradeReads()->met(...)),
            ),
            notHeld: static fn(): TheUpgradeTurnedOutToBe => new HowAnUpgradeReads()->signedOut(),
        );
    }

    /** Resume the session, ask the machine, and flatten what came back. */
    private function ask(): TheQualityTurnedOutToBe
    {
        $stack = $this->stack();

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheQualityTurnedOutToBe => $this->choosing->inForceOn($stack, $session)->either(
                found: static fn(TheQualityChosen $chosen): TheQualityTurnedOutToBe => new HowTheQualityReads()->this($chosen),
                met: $this->lettingGoIfRefused($stack, $session, new HowTheQualityReads()->met(...)),
            ),
            notHeld: static fn(): TheQualityTurnedOutToBe => new HowTheQualityReads()->signedOut(),
        );
    }
}
