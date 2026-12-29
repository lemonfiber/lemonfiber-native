<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use function array_shift;
use function array_values;

use Modules\Kernel\Api\ANewWayIn;
use Modules\Kernel\Api\ANewWayInAgreed;
use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\AnInvitationAgreed;
use Modules\Kernel\Api\AnInvitationAskedFor;
use Modules\Kernel\Api\Inviting;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheMembers;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatWasFoundOfTheMembers;
use Modules\Kernel\Api\WherePeopleSignIn;

use function sprintf;

/**
 * A stack that answers each thing asked of it with the next answer a test gave it, and remembers what it was asked.
 *
 * {@see AStackWithAFrontDoor}'s sibling, one conversation longer: every act
 * and every asking-after takes the next answer in line, so a test lays out a
 * whole exchange — the handle, then the rehearsal, then the handle, then the
 * invitation — and reads back what the screen sent at each step.
 *
 * Not `readonly`: what was asked is written when the asking happens.
 */
final class AStackThatInvites implements Inviting
{
    /** @var list<string> each thing asked, in order: `would`, `invite`, `would-reset`, `reset` or `after:<job>` */
    private array $asked = [];

    private ?AnInvitationAskedFor $rehearsed = null;

    private ?AnInvitationAgreed $agreed = null;

    private ?ANewWayIn $reset = null;

    /** How many times who is in was read, which is how a screen that polls is caught. */
    private int $readings = 0;

    /** @param list<WhatBecameOfTheWork<AnInvitation>> $answers */
    private function __construct(private array $answers, private readonly WhatWasFoundOfTheMembers $members) {}

    /**
     * A stack with nobody in yet that answers with these, one per thing asked, and then with nothing it recognises.
     *
     * @param WhatBecameOfTheWork<AnInvitation> ...$answers
     */
    public static function answering(WhatBecameOfTheWork ...$answers): self
    {
        return new self(array_values($answers), WhatWasFoundOfTheMembers::found(TheMembers::of()));
    }

    /** A stack the operator could not reach, for the reason given, however it is asked. */
    public static function met(Obstacle $why): self
    {
        return new self([WhatBecameOfTheWork::met($why), WhatBecameOfTheWork::met($why), WhatBecameOfTheWork::met($why)], WhatWasFoundOfTheMembers::met($why));
    }

    /** The same stack, with these members in it. */
    public function holding(TheMembers $members): self
    {
        return new self($this->answers, WhatWasFoundOfTheMembers::found($members));
    }

    /** The same stack, answering the reading of who is in with this instead. */
    public function readingAs(Obstacle $why): self
    {
        return new self($this->answers, WhatWasFoundOfTheMembers::met($why));
    }

    /** The same stack, whose media server signs its own people in there. */
    public function signingIn(WherePeopleSignIn $there): self
    {
        return new self($this->answers, $this->members->signingIn($there));
    }

    /** How many times who is in was read. */
    public function readings(): int
    {
        return $this->readings;
    }

    public function whoIsIn(Stack $stack, Session $session): WhatWasFoundOfTheMembers
    {
        $this->readings++;

        return $this->members;
    }

    /** @return list<string> */
    public function asked(): array
    {
        return $this->asked;
    }

    /** What the last rehearsal was asked with, or nothing where none was asked for. */
    public function rehearsedWith(): ?AnInvitationAskedFor
    {
        return $this->rehearsed;
    }

    /** What the last invitation sent was agreed to, or nothing where none was sent. */
    public function agreedTo(): ?AnInvitationAgreed
    {
        return $this->agreed;
    }

    /** What the last reset was asked or rehearsed with, or nothing where none was. */
    public function resetWith(): ?ANewWayIn
    {
        return $this->reset;
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function wouldInvite(Stack $stack, Session $session, AnInvitationAskedFor $asked): WhatBecameOfTheWork
    {
        $this->asked[] = 'would';
        $this->rehearsed = $asked;

        return $this->next();
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function invite(Stack $stack, Session $session, AnInvitationAgreed $agreed): WhatBecameOfTheWork
    {
        $this->asked[] = 'invite';
        $this->agreed = $agreed;

        return $this->next();
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function wouldGiveANewWayIn(Stack $stack, Session $session, ANewWayIn $asked): WhatBecameOfTheWork
    {
        $this->asked[] = 'would-reset';
        $this->reset = $asked;

        return $this->next();
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function giveANewWayIn(Stack $stack, Session $session, ANewWayInAgreed $agreed): WhatBecameOfTheWork
    {
        $this->asked[] = 'reset';
        $this->reset = $agreed->asked();

        return $this->next();
    }

    /** @return WhatBecameOfTheWork<AnInvitation> */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        $this->asked[] = sprintf('after:%s', $job->shown());

        return $this->next();
    }

    /**
     * The next answer in line, or the stack having no outcome once they have all been given.
     *
     * @return WhatBecameOfTheWork<AnInvitation>
     */
    private function next(): WhatBecameOfTheWork
    {
        return array_shift($this->answers) ?? WhatBecameOfTheWork::noOutcome();
    }
}
