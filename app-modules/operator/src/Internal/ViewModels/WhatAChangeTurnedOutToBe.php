<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What came back when a change was put to the stack.
 *
 * **Four ways this ends and the template branches on `went` first**, as every
 * other reading on this surface does — so a session that has gone shows the
 * sign-in prompt rather than a half-drawn proposal.
 *
 * `holds` and `wrote` are two questions rather than one, because the stances
 * answer them differently: a setting that already held the value answers yes
 * to the first and no to the second, and an operator told *written* about it
 * would go looking for a restart that never happened.
 *
 * `canBeAgreedTo` is a third: a blocked change neither holds what was asked
 * nor waits on a yes, and the yes is drawn only where one could write it.
 * A staged change whose cost this app has no word for is not offered a yes,
 * and `notOffered` is the catalogue key said in its place.
 *
 * `wasReadAnew` is a review the stack answered a yes with: nothing was written,
 * and it is read and agreed to like the first.
 *
 * `comesTo` is what the change would disturb, drawn before the yes.
 *
 * `consumers` is each service the stack reports a changed credential handed on
 * to, and how far, drawn only as the stack says it.
 */
final readonly class WhatAChangeTurnedOutToBe
{
    public function __construct(
        public HowTheReadingWent $went,
        public string $key,
        public string $fromSaid,
        public string $toSaid,
        public bool $holdsNothingYet,
        public string $costSaid,
        public string $stanceSaid,
        public bool $mustBeAgreedFirst,
        public bool $holdsWhatWasAsked,
        public bool $canBeAgreedTo,
        public bool $wroteSomething,
        public string $refusalSaid,
        public WhatAChangeComesToAsShown $comesTo,
        /** @var list<AHolderAsShown> */
        public array $consumers,
        public string $notOffered = '',
        public bool $wasReadAnew = false,
    ) {}

    /** The same review, given in answer to a yes, because what was agreed to had moved. */
    public function readAnew(): self
    {
        return new self($this->went, $this->key, $this->fromSaid, $this->toSaid, $this->holdsNothingYet, $this->costSaid, $this->stanceSaid, $this->mustBeAgreedFirst, $this->holdsWhatWasAsked, $this->canBeAgreedTo, $this->wroteSomething, $this->refusalSaid, $this->comesTo, $this->consumers, $this->notOffered, wasReadAnew: true);
    }
}
