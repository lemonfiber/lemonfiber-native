<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Closure;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ForgettingAgreed;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheForgetting;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\Presenters\HowForgettingReads;
use Modules\Operator\Internal\ViewModels\TheForgettingTurnedOutToBe;
use Native\Mobile\Edge\NativeComponent;

/**
 * Removing everything lemonfiber keeps, as its own act on the screen that lists it: asked about first, and the yes sent only with that list shown.
 *
 * The screen that uses it takes {@see \Modules\Kernel\Api\Forgetting} as a protected `$forgetting`.
 * Asking and removing each answer at once or as a job, followed by
 * {@see FollowsOneJobAtATime}, which shows what the job says while it runs.
 *
 * @phpstan-require-extends NativeComponent
 */
trait ForgetsWhatIsKept
{
    /** @use FollowsOneJobAtATime<TheForgettingTurnedOutToBe> */
    use FollowsOneJobAtATime;

    /** The list of what would go, while it is on the screen to be agreed to; none while a service the stack names still runs, so asking again is what is offered. */
    public ?TheForgetting $shownToForget = null;

    /** Whether the yes has been sent. */
    public bool $forgettingAgreed = false;

    /** The list a yes was sent against, while what became of that yes is not known. */
    public ?TheForgetting $agreedToForget = null;

    /** The list the stack refused to remove because it cannot tell what runs, while going on all the same may be agreed to. */
    public ?TheForgetting $shownUnseen = null;

    /** Whether the yes sent was the one to going on without knowing what runs. */
    public bool $forgettingUnseen = false;

    /** Ask what removing everything would take, removing nothing. */
    public function whatWouldGo(): void
    {
        $this->letGoOfTheList();
        $this->forgettingAgreed = false;
        $this->forgettingUnseen = false;
        $this->forget();
        $this->reported($this->forgettingPut(fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->forgetting->whatWouldGo($stack, $session)));
    }

    /** Remove everything, against the list on the screen; nothing is sent without that list. */
    public function forgetEverything(): void
    {
        $shown = $this->shownToForget;

        if (! $shown instanceof TheForgetting || ! $shown->got()->awaitsTheYes()) {
            return;
        }

        $this->forgettingAgreedTo(ForgettingAgreed::after($shown));
    }

    /** Remove everything without knowing what still runs, against the list the stack refused; nothing is sent without that refusal. */
    public function forgetUnseen(): void
    {
        $shown = $this->shownUnseen;

        if (! $shown instanceof TheForgetting) {
            return;
        }

        $this->forgettingUnseen = true;
        $this->forgettingAgreedTo(ForgettingAgreed::unseen($shown));
    }

    public function howForgettingIsGoing(): TheForgettingTurnedOutToBe
    {
        return $this->whatBecameOfTheJob();
    }

    protected function whatTheJobCameTo(Stack $stack, Session $session, Job $job): TheForgettingTurnedOutToBe
    {
        return $this->forgettingShown($this->forgetting->whatBecameOf($stack, $session, $job), $stack, $session);
    }

    protected function whileNoJobIsFollowed(): TheForgettingTurnedOutToBe
    {
        return new HowForgettingReads()->notAsked();
    }

    protected function withNoSessionHeld(): TheForgettingTurnedOutToBe
    {
        return new HowForgettingReads()->signedOut();
    }

    /** Send the yes, letting go of the list it was given against until the stack answers. */
    private function forgettingAgreedTo(ForgettingAgreed $agreed): void
    {
        $this->letGoOfTheList();
        $this->agreedToForget = $agreed->shown();
        $this->forgettingAgreed = true;
        $this->forget();
        $this->reported($this->forgettingPut(fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->forgetting->forget($stack, $session, $agreed)));
    }

    private function letGoOfTheList(): void
    {
        $this->shownToForget = null;
        $this->agreedToForget = null;
        $this->shownUnseen = null;
    }

    /** The stack refused: nothing went, so it may be asked again, and going on all the same is asked only where it takes that for the list agreed to. */
    private function forgettingRefused(ARefusalInItsWords $why): TheForgettingTurnedOutToBe
    {
        $agreed = $this->agreedToForget;
        $this->letGoOfTheList();
        $this->forgettingAgreed = false;
        $this->shownUnseen = $why->goesOnAllTheSame() && $agreed instanceof TheForgetting && $agreed->listed()->takes()->running()->listing() !== '' ? $agreed : null;

        return new HowForgettingReads()->refused($why);
    }

    /** @param Closure(Stack, Session): WhatBecameOfTheWork<TheForgetting> $asking */
    private function forgettingPut(Closure $asking): TheForgettingTurnedOutToBe
    {
        $stack = $this->stack();

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheForgettingTurnedOutToBe => $this->forgettingShown($asking($stack, $session), $stack, $session),
            notHeld: static fn(): TheForgettingTurnedOutToBe => new HowForgettingReads()->signedOut(),
        );
    }

    /**
     * @param WhatBecameOfTheWork<TheForgetting> $became
     */
    private function forgettingShown(WhatBecameOfTheWork $became, Stack $stack, Session $session): TheForgettingTurnedOutToBe
    {
        return $became->either(
            underway: function (Job $job): TheForgettingTurnedOutToBe {
                $this->follow($job);

                return new HowForgettingReads()->running();
            },
            answered: function (TheForgetting $forgetting): TheForgettingTurnedOutToBe {
                $this->shownToForget = $forgetting->got()->awaitsTheYes() && ! $this->forgettingAgreed && ! $forgetting->listed()->takes()->running()->namesAny() ? $forgetting : null;

                return new HowForgettingReads()->answered($forgetting);
            },
            ended: fn(?WhyTheWorkEnded $why): TheForgettingTurnedOutToBe => new HowForgettingReads()->ended($why),
            refused: $this->forgettingRefused(...),
            met: function (Obstacle $why) use ($stack, $session): TheForgettingTurnedOutToBe {
                $this->letGoOfTheSession($why, $stack, $session);

                return new HowForgettingReads()->met($why, $this->forgettingAgreed);
            },
        );
    }
}
