<?php

declare(strict_types=1);

namespace Tests\Support\Fakes;

use Closure;
use Modules\Kernel\Api\ASecretToEnter;
use Modules\Kernel\Api\EnteringASecret;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheSecretAsEntered;
use Modules\Kernel\Api\WhatBecameOfTheWork;

/**
 * A stack that takes the value of a secret a service waits for and says what entering it came to, as a test arranges.
 *
 * It spends each value on taking it, as the adapter spends it on the one
 * exchange, and remembers what it was given so a test can say what was sent.
 */
final class AStackThatTakesASecret implements EnteringASecret
{
    /** The handle entering a secret is answered with. */
    public const string THE_ENTRY = 'an-entry-of-a-secret';

    /** @var array<string, string> every value taken, by the secret it was entered for, in order */
    private array $taken = [];

    /** @var list<Job> */
    private array $followed = [];

    /**
     * @param Closure(): WhatBecameOfTheWork<TheSecretAsEntered> $taking
     * @param Closure(): WhatBecameOfTheWork<TheSecretAsEntered> $becoming
     */
    private function __construct(private readonly Closure $taking, private readonly Closure $becoming) {}

    /**
     * A stack taking the value on, and saying `$entered` of it once asked after.
     *
     * @param WhatBecameOfTheWork<TheSecretAsEntered> $entered
     */
    public static function answering(WhatBecameOfTheWork $entered): self
    {
        return new self(
            static fn(): WhatBecameOfTheWork => WhatBecameOfTheWork::underway(Job::named(self::THE_ENTRY)),
            static fn(): WhatBecameOfTheWork => $entered,
        );
    }

    /**
     * A stack answering entering a value with `$said` at once, taking nothing on.
     *
     * @param WhatBecameOfTheWork<TheSecretAsEntered> $said
     */
    public static function sayingAtOnce(WhatBecameOfTheWork $said): self
    {
        return new self(static fn(): WhatBecameOfTheWork => $said, static fn(): WhatBecameOfTheWork => $said);
    }

    /** A stack nobody enters a secret on in the test: an entry it is given ends with nothing said. */
    public static function neverAsked(): self
    {
        return self::sayingAtOnce(WhatBecameOfTheWork::noOutcome());
    }

    /**
     * @return WhatBecameOfTheWork<TheSecretAsEntered>
     */
    public function enter(Stack $stack, Session $session, ASecretToEnter $secret): WhatBecameOfTheWork
    {
        $this->taken[$secret->secret()] = $secret->forTheExchange();

        return ($this->taking)();
    }

    /**
     * @return WhatBecameOfTheWork<TheSecretAsEntered>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork
    {
        $this->followed[] = $job;

        return ($this->becoming)();
    }

    /** @return array<string, string> every value taken, by the secret it was entered for */
    public function taken(): array
    {
        return $this->taken;
    }

    /** @return list<Job> every handle asked after, in order */
    public function followed(): array
    {
        return $this->followed;
    }
}
