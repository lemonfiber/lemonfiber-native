<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\AnAction;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ASecretToEnter;
use Modules\Kernel\Api\Credential;
use Modules\Kernel\Api\EnteringTheSecret;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheSecretAsEntered;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\Presenters\HowEnteringASecretReads;
use Modules\Operator\Internal\ViewModels\AnOffer;
use Modules\Operator\Internal\ViewModels\EnteringASecretAsShown;
use Modules\Operator\Internal\ViewModels\TheSecretEntryTurnedOutToBe;

use function trim;

/**
 * Entering the value of a secret a service held back waits for, from wherever the screen shows that service: typed into a field that never shows it, sent once as `settings-secret`, and followed.
 *
 * What is typed is held as a string only while it is in the field, because a
 * field holds characters. At the tap it is taken out of the field before
 * anything is sent, becomes a {@see Credential}, and is spent on the one
 * exchange; nothing this screen keeps, draws or answers holds it after that.
 * Which secret the stack takes is the stack's to decide: one nothing waits
 * for, or one already held, is refused in its own words, naming the secret
 * and never the value.
 *
 * The screen that uses it takes {@see \Modules\Kernel\Api\EnteringASecret} as
 * a protected `$keeping` and {@see \Modules\Kernel\Api\SecureStorage} as
 * `$storage`, is `#[Concealed]`, follows the entry through {@see FollowsAJob}
 * for {@see ASettingChangeFollowed::TheSecret}, answers that case's hooks
 * through {@see whatEnteringCameTo()}, and reads what it moved again once a
 * secret was entered.
 */
trait EntersASecret
{
    /** The secret whose field is open, by its name; blank while none is. */
    public string $secretOpen = '';

    /**
     * What is typed into the open secret's field, never drawn.
     *
     * `public` because `NativeComponent::__syncProperty()` writes only public
     * properties; emptied the moment it is sent, and whenever the field closes.
     */
    public string $secretTyped = '';

    /** Open the field for this secret, closing any other; while a value is on its way, nothing opens. */
    public function openTheSecret(string $secret): void
    {
        if ($this->awaitsAnOutcome(ASettingChangeFollowed::TheSecret) || trim($secret) === '') {
            return;
        }

        $this->secretTyped = '';
        $this->secretOpen = trim($secret);
        $this->forget(ASettingChangeFollowed::TheSecret);
    }

    /** Send what is typed for the open secret, emptying the field first; with no secret open, nothing typed, or a value on its way, nothing is sent. */
    public function enterTheSecret(): void
    {
        $typed = $this->secretTyped;
        $this->secretTyped = '';

        if ($this->secretOpen === '' || trim($typed) === '' || $this->awaitsAnOutcome(ASettingChangeFollowed::TheSecret)) {
            return;
        }

        $secret = ASecretToEnter::named($this->secretOpen, Credential::of($typed));
        $this->forget(ASettingChangeFollowed::TheSecret);
        $this->reported($this->putTheSecret($secret), ASettingChangeFollowed::TheSecret);
    }

    /** Close the field and leave what entering came to, emptying what was typed. */
    public function leaveTheSecret(): void
    {
        $this->secretOpen = '';
        $this->secretTyped = '';
        $this->forget(ASettingChangeFollowed::TheSecret);
    }

    /** Entering a secret as the screen offers it, never with what is typed. */
    public function entering(): EnteringASecretAsShown
    {
        return new EnteringASecretAsShown($this->secretOpen, $this->awaitsAnOutcome(ASettingChangeFollowed::TheSecret), $this->offered(EnteringTheSecret::EnterIt));
    }

    /** Where entering a secret has got to, asked once per frame. */
    public function howEnteringGoes(): TheSecretEntryTurnedOutToBe
    {
        $report = $this->whatBecameOfTheJob(ASettingChangeFollowed::TheSecret);

        return $report instanceof TheSecretEntryTurnedOutToBe ? $report : new HowEnteringASecretReads()->notAsked();
    }

    /** What a button for this action says, asked of the stack before it is drawn. */
    abstract public function offered(AnAction $action): AnOffer;

    /** Read what a change, a secret entered among them, may have moved again, keeping whatever else the screen holds open. */
    abstract protected function readAgainAfterAChange(): void;

    /** What became of entering the secret the job is for. */
    protected function whatEnteringCameTo(Stack $stack, Session $session, Job $job): TheSecretEntryTurnedOutToBe
    {
        return $this->heardFromTheKeeper($this->keeping->whatBecameOf($stack, $session, $job), $stack, $session);
    }

    private function putTheSecret(ASecretToEnter $secret): TheSecretEntryTurnedOutToBe
    {
        $stack = $this->stack();

        return $this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheSecretEntryTurnedOutToBe => $this->heardFromTheKeeper($this->keeping->enter($stack, $session, $secret), $stack, $session),
            notHeld: static fn(): TheSecretEntryTurnedOutToBe => new HowEnteringASecretReads()->signedOut(),
        );
    }

    /**
     * What the stack said of entering it, as the screen draws it, following the job it named.
     *
     * @param WhatBecameOfTheWork<TheSecretAsEntered> $became
     */
    private function heardFromTheKeeper(WhatBecameOfTheWork $became, Stack $stack, Session $session): TheSecretEntryTurnedOutToBe
    {
        return $became->either(
            underway: function (Job $job): TheSecretEntryTurnedOutToBe {
                $this->follow($job, ASettingChangeFollowed::TheSecret);

                return new HowEnteringASecretReads()->running();
            },
            answered: function (TheSecretAsEntered $entered): TheSecretEntryTurnedOutToBe {
                $this->secretOpen = '';
                $this->readAgainAfterAChange();

                return new HowEnteringASecretReads()->answered($entered);
            },
            ended: static fn(?WhyTheWorkEnded $why): TheSecretEntryTurnedOutToBe => new HowEnteringASecretReads()->ended($why),
            refused: static fn(ARefusalInItsWords $why): TheSecretEntryTurnedOutToBe => new HowEnteringASecretReads()->refused($why),
            met: function (Obstacle $why) use ($stack, $session): TheSecretEntryTurnedOutToBe {
                $this->letGoOfTheSession($why, $stack, $session);

                return new HowEnteringASecretReads()->met($why);
            },
        );
    }
}
