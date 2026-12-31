<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Closure;
use Modules\Kernel\Api\ANewWayIn;
use Modules\Kernel\Api\ANewWayInAgreed;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SomebodyInTheHousehold;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhetherACodeIsWanted;
use Modules\Kernel\Api\WhetherADeviceIsLost;
use Modules\Operator\Internal\ViewModels\ARefusalAsShown;

/**
 * Giving somebody already in the household a new way in: who, whether with a one-time code, and whether a device of theirs is lost.
 *
 * A reset for a lost device is rehearsed first, and its yes answers that rehearsal.
 */
trait GivesANewWayIn
{
    /** Whom a new way in is about to be given to, or empty where nobody was picked. */
    public string $member = '';

    /** Whether a one-time code is asked for with it. */
    public bool $resetGivesACode = false;

    /** Whether a device of theirs is lost. */
    public bool $aDeviceIsLost = false;

    /** Whether the reset in hand was only rehearsed. */
    public bool $theResetIsOnlyRehearsed = false;

    /** What the reset being followed was asked with, or nothing where none is. */
    public ?ANewWayIn $reset = null;

    /** Pick somebody in the list to give a new way in; a name not in it picks nobody. */
    public function wouldGiveANewWayIn(string $name): void
    {
        $this->neverMind();

        foreach ($this->answer()->members as $member) {
            if ($member->name === $name) {
                $this->member = $name;
            }
        }
    }

    public function neverMind(): void
    {
        $this->member = '';
        $this->resetGivesACode = false;
        $this->aDeviceIsLost = false;
    }

    public function resetCodeTurned(): void
    {
        $this->resetGivesACode = ! $this->resetGivesACode;
    }

    public function lostDeviceTurned(): void
    {
        $this->aDeviceIsLost = ! $this->aDeviceIsLost;
    }

    /** Give the person picked a new way in, or say first where they would be signed out where a device is lost. */
    public function giveANewWayIn(): void
    {
        if ($this->member === '') {
            return;
        }

        $asked = ANewWayIn::for(SomebodyInTheHousehold::called($this->member))
            ->giving($this->resetGivesACode ? WhetherACodeIsWanted::Wanted : WhetherACodeIsWanted::Unwanted)
            ->where($this->aDeviceIsLost ? WhetherADeviceIsLost::Lost : WhetherADeviceIsLost::NoneLost);

        $this->startAgain();
        $this->reset = $asked;

        if ($asked->device() === WhetherADeviceIsLost::Lost) {
            $this->theResetIsOnlyRehearsed = true;
            $this->ask($asked->who()->name(), fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->inviting->wouldGiveANewWayIn($stack, $session, $asked));

            return;
        }

        $this->giveIt(ANewWayInAgreed::plainly($asked));
    }

    /** Say yes to the reset that was rehearsed, once the stack said where it signs them out. */
    public function agreeToTheReset(): void
    {
        $asked = $this->reset;
        $shown = $this->invitation;

        if (! $asked instanceof ANewWayIn || ! $shown instanceof AnInvitation || ! $shown->wasRehearsed()) {
            return;
        }

        $this->invitation = null;
        $this->forget();
        $this->giveIt(ANewWayInAgreed::after($asked, $shown));
    }

    /** Whether a rehearsal for a lost device was refused, which says what a yes still does for that device. */
    public function mayGoAheadForTheLostDevice(): bool
    {
        return $this->theResetIsOnlyRehearsed && $this->isForALostDevice() && $this->howItIsGoing()->refusal instanceof ARefusalAsShown;
    }

    /** Say yes to what the refused rehearsal said is still done for the lost device. */
    public function goAheadForTheLostDevice(): void
    {
        $asked = $this->reset;

        if (! $asked instanceof ANewWayIn || ! $this->mayGoAheadForTheLostDevice()) {
            return;
        }

        $this->forget();
        $this->giveIt(ANewWayInAgreed::havingReadTheRefusal($asked));
    }

    /** Whether the reset in hand is for a lost device. */
    public function isForALostDevice(): bool
    {
        return $this->reset?->device() === WhetherADeviceIsLost::Lost;
    }

    /** Whether the act in hand was asked for with a one-time code. */
    public function aCodeComes(): bool
    {
        return ($this->reset ?? $this->asked)?->code() === WhetherACodeIsWanted::Wanted;
    }

    /** Ask the same reset again, which the stack takes up where it left off. */
    public function resetAgain(): void
    {
        $asked = $this->reset;

        if (! $asked instanceof ANewWayIn) {
            return;
        }

        $this->member = $asked->who()->name();
        $this->resetGivesACode = $asked->code() === WhetherACodeIsWanted::Wanted;
        $this->aDeviceIsLost = $asked->device() === WhetherADeviceIsLost::Lost;
        $this->giveANewWayIn();
    }

    /** @param Closure(Stack, Session): WhatBecameOfTheWork<AnInvitation> $asking */
    abstract protected function ask(string $name, Closure $asking): void;

    private function giveIt(ANewWayInAgreed $agreed): void
    {
        $this->theResetIsOnlyRehearsed = false;
        $this->ask($agreed->asked()->who()->name(), fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->inviting->giveANewWayIn($stack, $session, $agreed));
    }
}
