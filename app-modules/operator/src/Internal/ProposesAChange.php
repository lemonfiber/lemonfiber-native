<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use function array_keys;

use Closure;
use Modules\Kernel\Api\Adjusting;
use Modules\Kernel\Api\ASettingAgreed;
use Modules\Kernel\Api\ASettingChange;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheSettingAsChanged;
use Modules\Kernel\Api\WhatTheSettingRunDid;
use Modules\Kernel\Api\WhatTheStackMadeOfIt;
use Modules\Kernel\Api\WhatToSet;
use Modules\Kernel\Api\WhereTheChangeStands;
use Modules\Kernel\Api\WhetherToWait;
use Modules\Operator\Internal\Presenters\HowAChangeReads;
use Modules\Operator\Internal\Presenters\HowALandingReads;
use Modules\Operator\Internal\Presenters\HowASettingChangeReads;
use Modules\Operator\Internal\Presenters\HowEnteringASecretReads;
use Modules\Operator\Internal\ViewModels\HowTheLandingWent;
use Modules\Operator\Internal\ViewModels\SaysWhereTheWorkStands;
use Modules\Operator\Internal\ViewModels\TheSecretEntryTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\TheSettingChangeTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\WhatAChangeTurnedOutToBe;
use UnitEnum;

/**
 * Changing one setting through the stack's review: asked, agreed to, and followed where the stack takes it on as a job.
 *
 * It follows three jobs through {@see FollowsAJob}, each with its own report:
 * a change to the settings store, a change to the configuration, followed
 * through {@see FollowsAConfigurationChange}, and a secret a service held back
 * waits for, entered through {@see EntersASecret}, after which the screen
 * reads again.
 *
 * The write is the one the stack names for the key: `settings-set` under the
 * name the screen's `keptAs()` reads off the stack's entry, `config-set` where
 * it names none.
 */
trait ProposesAChange
{
    use PutsASettingChange;
    use FollowsAConfigurationChange;
    use EntersASecret;
    /** @use FollowsAJob<SaysWhereTheWorkStands> */
    use FollowsAJob;

    /**
     * What the operator has typed into the setting open for changing, while one is.
     *
     * `public`, as {@see PairByTyping}'s is and for its reason:
     * `NativeComponent::__syncProperty()` writes only public, non-static
     * properties, so a protected one is never assigned. Public mutable state is
     * what `enforceReadonlyPublicProperty` refuses, and `phpstan.neon` says why
     * a screen is the one place that rule cannot apply.
     *
     * Seeded from the value the stack showed when a setting is opened, so the
     * common edit — one character of a path — does not begin by retyping the
     * whole thing.
     */
    public ?string $typed = null;

    /** Which setting is open for changing, where one is. */
    public ?string $changing = null;

    /** Where the proposal stands, once one has been put to the stack. */
    public ?WhatAChangeTurnedOutToBe $proposed = null;

    /** The change last put to the stack, as it was typed then; `public` so it is kept from one frame to the next. */
    public ?WhatToSet $lastPut = null;

    /** The review that waits on a yes, with the value it is of; none where none does. `public` for the reason above. */
    public ?ASettingAgreed $reviewed = null;

    /**
     * Which setting is open for changing, or nothing.
     *
     * A string rather than the row, because the template asks it per row and
     * a comparison against a key is the cheapest true thing to ask.
     */
    public function changing(): string
    {
        return $this->changing ?? '';
    }

    /** Open a setting for changing, seeded with what it holds, where the screen offers a control for it. */
    public function change(string $key): void
    {
        $seed = $this->seedFor($key);

        if ($seed === null) {
            $this->never();

            return;
        }

        $this->startAgain();
        $this->putAwayWhatEnded();
        $this->changing = $key;
        $this->typed = $seed;
        $this->proposed = null;
        $this->reviewed = null;
    }

    /** Close the open setting without asking the stack anything. */
    public function never(): void
    {
        $this->startAgain();
        $this->changing = null;
        $this->typed = null;
        $this->proposed = null;
        $this->reviewed = null;
    }

    /**
     * Ask what setting it to what has been typed would come to.
     *
     * Nothing is written. What comes back is shown, and the agreeing is a
     * second tap — which is what makes the thing an operator agrees to the
     * thing they were shown.
     */
    public function wouldBe(string $key): void
    {
        $named = $this->keptAs($key);

        if ($named !== null) {
            $typed = $this->typed;

            if ($typed !== null && $this->mayBePut($key, $named)) {
                $this->rehearseInTheStore(ASettingChange::toHold($named, $typed));
            }

            return;
        }

        $typed = $this->typed;

        if ($typed === null || ! $this->isOpen($key)) {
            $this->proposed = new HowAChangeReads()->nothingOpen();

            return;
        }

        $asked = WhatToSet::to($key, $typed);
        $this->lastPut = $asked;
        $this->proposed = $this->put(
            $key,
            static fn(Adjusting $adjusting, Stack $stack, Session $session): WhatTheStackMadeOfIt => $adjusting->wouldBe($stack, $session, $asked),
            new HowAChangeReads()->stands(...),
        );
    }

    /**
     * Set it, having been shown what that would come to.
     *
     * What is sent is the value that was reviewed, whatever the field holds by
     * now, and a review is spent by the yes it is given to. Where the stack
     * answers with its review anew, that one waits on a yes of its own.
     *
     * The listing is dropped afterwards rather than patched: what the stack
     * now holds is the stack's to say, and a screen editing its own copy of
     * the row would be showing the operator what it believes rather than what
     * is there.
     */
    public function agree(string $key, string $letting = WhetherToWait::GoAheadNow->value): void
    {
        $named = $this->keptAs($key);

        if ($named !== null) {
            if ($this->mayBePut($key, $named) && $this->rehearsedOnly($named)) {
                $this->carryOutWhatWasRehearsed();
            }

            return;
        }

        if ($this->proposed instanceof WhatAChangeTurnedOutToBe && $this->proposed->key === $key && $this->proposed->notOffered !== '') {
            return;
        }

        $agreed = $this->reviewed;

        if (! $agreed instanceof ASettingAgreed || $agreed->asked()->key !== $key || ! $this->isOpen($key)) {
            $this->proposed = new HowAChangeReads()->nothingOpen();

            return;
        }

        $waits = WhetherToWait::tryFrom($letting) ?? WhetherToWait::GoAheadNow;
        $this->proposed = $this->put(
            $key,
            static fn(Adjusting $adjusting, Stack $stack, Session $session): WhatTheStackMadeOfIt => $adjusting->agreedTo($stack, $session, $agreed, $waits),
            new HowAChangeReads()->afterAYes(...),
            $waits,
        );
        $this->readAgainAfterAChange();
    }

    /**
     * The proposal, where it is about this row: what a change agreed to once
     * the downloads land came to, once it was made, and the review open for
     * this row otherwise, or what stood in the way of either.
     *
     * Asked per row rather than held once and compared in the template,
     * because a control inside a listing acts on the row it is drawn beside —
     * a screen holding one proposal and a template that forgot to check whose
     * it was would show the review of one setting under another.
     */
    public function proposalFor(string $key): ?WhatAChangeTurnedOutToBe
    {
        $landed = $this->landing();

        if ($landed->key === $key && $landed->came instanceof WhatAChangeTurnedOutToBe) {
            return $landed->came;
        }

        $proposed = $this->proposed;

        return match (true) {
            ! $proposed instanceof WhatAChangeTurnedOutToBe => null,
            $proposed->went->cameBack() => $proposed->key === $key ? $proposed : null,
            default => $this->changing === $key ? $proposed : null,
        };
    }

    /** What the setting holds to open it with, or nothing where this screen offers no control for it. */
    abstract protected function seedFor(string $key): ?string;

    /** Whether this screen may put a change of this key to the stack, asked again at the moment it is put. */
    abstract protected function mayBeChanged(string $key): bool;

    /** The name `settings-set` takes for this key, as the stack's entry for it says, or nothing where `config-set` takes it. */
    abstract protected function keptAs(string $key): ?string;

    /** What became of the change to the settings store, or of the change waiting for the downloads. */
    protected function whatBecameOfIt(Stack $stack, Session $session, Job $job, UnitEnum $for): TheSettingChangeTurnedOutToBe|HowTheLandingWent|TheSecretEntryTurnedOutToBe
    {
        return match (ASettingChangeFollowed::asked($for)) {
            ASettingChangeFollowed::InTheStore => $this->whatBecameOfTheChange($stack, $session, $job),
            ASettingChangeFollowed::InTheConfiguration => $this->whatTheLandingCameTo($stack, $session, $job),
            ASettingChangeFollowed::TheSecret => $this->whatEnteringCameTo($stack, $session, $job),
        };
    }

    protected function whileNothingIsFollowed(UnitEnum $for): TheSettingChangeTurnedOutToBe|HowTheLandingWent|TheSecretEntryTurnedOutToBe
    {
        return match (ASettingChangeFollowed::asked($for)) {
            ASettingChangeFollowed::InTheStore => new HowASettingChangeReads()->notAsked(),
            ASettingChangeFollowed::InTheConfiguration => new HowALandingReads()->nothingWaits(),
            ASettingChangeFollowed::TheSecret => new HowEnteringASecretReads()->notAsked(),
        };
    }

    protected function withoutASession(UnitEnum $for): TheSettingChangeTurnedOutToBe|HowTheLandingWent|TheSecretEntryTurnedOutToBe
    {
        return match (ASettingChangeFollowed::asked($for)) {
            ASettingChangeFollowed::InTheStore => new HowASettingChangeReads()->signedOut(),
            ASettingChangeFollowed::InTheConfiguration => new HowALandingReads()->signedOut(),
            ASettingChangeFollowed::TheSecret => new HowEnteringASecretReads()->signedOut(),
        };
    }


    protected function theStoreAnswered(?TheSettingAsChanged $report): void
    {
        if (! $report instanceof TheSettingAsChanged || $report->did() !== WhatTheSettingRunDid::Rehearsed) {
            $this->readAgainAfterAChange();
        }
    }

    /**
     * Hold this review for a yes where it is of the setting open and of the value last put, and takes one.
     *
     * A review already waiting on a yes is kept, so an earlier change
     * that ends meanwhile takes no yes away.
     */
    protected function mayBeAgreedTo(WhereTheChangeStands $stands): void
    {
        $asked = $this->lastPut;

        if (! $this->reviewed instanceof ASettingAgreed && $asked instanceof WhatToSet && $asked->key === $this->changing && $stands->change->key === $asked->key && $stands->takesAYes()) {
            $this->reviewed = ASettingAgreed::having($asked, $stands);
        }
    }

    /** Whether this key is the one open, and both it and the name it is kept under may be changed, asked at the moment it is put. */
    private function mayBePut(string $key, string $named): bool
    {
        return $this->changing === $key && $this->mayBeChanged($key) && $this->mayBeChanged($named);
    }

    /** Whether the rehearsal a yes would carry out moves this setting and nothing else. */
    private function rehearsedOnly(string $named): bool
    {
        $moved = [];

        foreach ($this->asked ?? [] as $setting => $value) {
            $moved[$setting] = $value;
        }

        return array_keys($moved) === [$named];
    }

    /** Whether this key is the one open and may be changed, asked at the moment something is put to the stack. */
    private function isOpen(string $key): bool
    {
        return $this->changing === $key && $this->mayBeChanged($key);
    }

    /**
     * The one path to the stack that both asking and agreeing take.
     *
     * The review a yes was waiting on is let go of first, so no yes is given
     * twice; whatever review comes back takes its place.
     *
     * @param Closure(Adjusting, Stack, Session): WhatTheStackMadeOfIt        $asking
     * @param Closure(WhereTheChangeStands): WhatAChangeTurnedOutToBe $reads
     */
    private function put(string $key, Closure $asking, Closure $reads, WhetherToWait $letting = WhetherToWait::GoAheadNow): WhatAChangeTurnedOutToBe
    {
        $this->reviewed = null;
        $this->putAwayWhatEnded();
        $stack = $this->stack();

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): WhatAChangeTurnedOutToBe => $asking($this->adjusting, $stack, $session)->either(
                said: function (WhereTheChangeStands $stands) use ($reads): WhatAChangeTurnedOutToBe {
                    $this->mayBeAgreedTo($stands);

                    return $reads($stands);
                },
                refused: function (Obstacle $why) use ($stack, $session): WhatAChangeTurnedOutToBe {
                    $this->letGoOfTheSession($why, $stack, $session);

                    return new HowAChangeReads()->met($why);
                },
                underway: fn(Job $job): WhatAChangeTurnedOutToBe => $this->followTheChange($job, $key, $letting),
            ),
            notHeld: static fn(): WhatAChangeTurnedOutToBe => new HowAChangeReads()->signedOut(),
        );
    }
}
