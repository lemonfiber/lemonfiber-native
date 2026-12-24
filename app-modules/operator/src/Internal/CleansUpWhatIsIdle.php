<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\ACleanupPlanId;
use Modules\Kernel\Api\CleaningUpWhatIsIdle;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheCleanup;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Operator\Internal\Presenters\HowCleanupReads;
use Modules\Operator\Internal\ViewModels\TheCleanupAsShown;
use Modules\Operator\Internal\ViewModels\TheRunTurnedOutToBe;
use Native\Mobile\Edge\NativeComponent;

/**
 * Drawing a cleanup plan, confirming the plan shown and no other, applying it, and running the proof, from the cleanup screen, with cleanup as the stack then answers it.
 *
 * A confirmation holds the id of the plan it was given. Applying sends that id
 * alone, and only while that plan is still the one shown, so a plan the stack
 * re-presents is confirmed afresh and a confirmation never carries to a later run.
 *
 * The screen that uses it takes {@see \Modules\Kernel\Api\CleaningUpTheLibrary}
 * as a private `$cleaning`, {@see \Modules\Kernel\Api\SecureStorage} as a
 * private `$storage` and {@see \Modules\Kernel\Api\Clock} as a private
 * `$clock`, and holds its reading as a public `$answered`.
 *
 * @phpstan-require-extends NativeComponent
 */
trait CleansUpWhatIsIdle
{
    /** @use AsksWorkOfWhatItShows<TheCleanup> */
    use AsksWorkOfWhatItShows;

    /** The id of the plan the operator is confirming; empty where none is. */
    public string $confirming = '';

    /** Draw a plan: every candidate, nothing removed. */
    public function drawAPlan(): void
    {
        $this->confirming = '';
        $this->sending(CleaningUpWhatIsIdle::Plan, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->cleaning->plan($stack, $session));
    }

    /** Ask to confirm the plan shown; nothing is removed yet. */
    public function confirm(): void
    {
        $this->confirming = $this->mayConfirm() ? $this->answer()->plan : '';
    }

    /** Leave the plan shown unconfirmed. */
    public function keep(): void
    {
        $this->confirming = '';
    }

    /** Remove the files of the plan confirmed, while it is still the plan shown. */
    public function apply(): void
    {
        $plan = $this->confirming;
        $confirmed = $this->isConfirming();
        $this->confirming = '';

        if (! $confirmed) {
            return;
        }

        $this->sending(CleaningUpWhatIsIdle::Apply, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->cleaning->apply($stack, $session, ACleanupPlanId::drawnAs($plan)));
    }

    /** Prove cleanup against the record of playback, the request service and the curators. */
    public function prove(): void
    {
        $this->sending(CleaningUpWhatIsIdle::Prove, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->cleaning->prove($stack, $session));
    }

    /** Whether the plan shown may be confirmed: one is drawn, it holds a file, cleanup is not held, and no title it holds is of a kind this app has no word for. */
    public function mayConfirm(): bool
    {
        $shown = $this->answer();

        return $shown->plan !== '' && $shown->files > 0 && ! $shown->held && $shown->notOffered === '';
    }

    /** Whether the operator is confirming the plan shown, and no other. */
    public function isConfirming(): bool
    {
        return $this->confirming !== '' && $this->confirming === $this->answer()->plan && $this->mayConfirm();
    }

    abstract public function answer(): TheCleanupAsShown;

    protected function whatTheJobCameTo(Stack $stack, Session $session, Job $job): TheRunTurnedOutToBe
    {
        return $this->workShown($this->cleaning->whatBecameOf($stack, $session, $job), $stack, $session);
    }

    /** @param TheCleanup $reading */
    protected function nowShowing(object $reading): void
    {
        $this->answered = new HowCleanupReads()->these($reading, $this->clock->now());
    }
}
