<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_all;

/**
 * What putting a run back came to, as the stack reported it.
 *
 * Three lists and a flag. What went back; what was **left**, each with why,
 * which is the list worth reading when it is not empty; and what going back
 * means beyond the changes themselves. The flag says whether any of it
 * happened: a rehearsal names the same changes as what *would* go back and
 * what it cannot promise.
 *
 * **What going back did to grants is its own two lists.** Putting changes
 * back that gave a third-party plugin a credential ends that grant, and
 * putting back a revoke gives it again; none at all is the common answer.
 *
 * **Complete only where nothing was left.** {@see self::leftNothing()} is the
 * one place that is decided, so a partial reversal cannot be drawn as a whole
 * one by a screen that forgot to look at the second list.
 */
final readonly class ARunPutBack
{
    private function __construct(
        private WhetherItWasRehearsed $rehearsed,
        private WhatWentBack $reversed,
        private ChangesAndWhy $left,
        private ChangesAndWhy $noted,
        private TheGrantsEnded $ended,
        private TheCredentialGrants $given,
        private TheTitlesDeleted $deletes,
        private AnOffer $offer,
    ) {}

    /** The report as the stack gave it. */
    public static function reported(
        WhetherItWasRehearsed $rehearsed,
        WhatWentBack $reversed,
        ChangesAndWhy $left,
        ChangesAndWhy $noted,
    ): self {
        return new self($rehearsed, $reversed, $left, $noted, TheGrantsEnded::these(), TheCredentialGrants::of(), TheTitlesDeleted::of(), AnOffer::none());
    }

    /** The same report, ending these grants and giving these again. */
    public function touchingGrants(TheGrantsEnded $ended, TheCredentialGrants $given): self
    {
        return new self($this->rehearsed, $this->reversed, $this->left, $this->noted, $ended, $given, $this->deletes, $this->offer);
    }

    /** The same report, deleting the files of these titles, under the name a yes to that carries back. */
    public function deleting(TheTitlesDeleted $deletes, AnOffer $offer): self
    {
        return new self($this->rehearsed, $this->reversed, $this->left, $this->noted, $this->ended, $this->given, $deletes, $offer);
    }

    /** Every title whose files it deletes, or would. */
    public function deletes(): TheTitlesDeleted
    {
        return $this->deletes;
    }

    /** The name a yes to deleting them carries back, or none. */
    public function offer(): AnOffer
    {
        return $this->offer;
    }

    /** Whether a yes can follow it: a rehearsal that would delete nothing, or that named what it would delete, each title a thing this app has a word for. */
    public function takesAYes(): bool
    {
        if ($this->rehearsed !== WhetherItWasRehearsed::Rehearsed) {
            return false;
        }

        return $this->deletes->count() === 0 || ($this->offer->wasNamed() && array_all([...$this->deletes], static fn(ATitleDeleted $title): bool => $title->isOffered()));
    }

    /** Every grant to a third-party plugin going back ended, or would end. */
    public function ended(): TheGrantsEnded
    {
        return $this->ended;
    }

    /** Every grant to a third-party plugin going back gave again, or would give again. */
    public function given(): TheCredentialGrants
    {
        return $this->given;
    }

    /** Whether this only said what would go back, or put it back. */
    public function rehearsed(): WhetherItWasRehearsed
    {
        return $this->rehearsed;
    }

    /** What went back, or would. */
    public function reversed(): WhatWentBack
    {
        return $this->reversed;
    }

    /** What did not go back, or could not be promised, each with why. */
    public function left(): ChangesAndWhy
    {
        return $this->left;
    }

    /** What going back means beyond the changes themselves. */
    public function noted(): ChangesAndWhy
    {
        return $this->noted;
    }

    /** Whether everything went back, which is only where nothing was left. */
    public function leftNothing(): bool
    {
        return $this->left->count() === 0;
    }

    /** Whether any grant it ended or gave again is of the operator's own credential. */
    public function namesTheOperatorsOwn(): bool
    {
        return $this->ended->includeTheOperatorsOwn() || $this->given->includeTheOperatorsOwn();
    }
}
