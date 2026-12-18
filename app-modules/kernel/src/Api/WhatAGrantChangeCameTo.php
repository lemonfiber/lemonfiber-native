<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the stack answered asking to end or give a grant: what the change would come to or came to, and every credential and grant as they stand after.
 */
final readonly class WhatAGrantChangeCameTo
{
    private function __construct(private AGrantChange $change, private TheCredentialsHeld $held) {}

    /** That change, with the credentials and grants the answer carried. */
    public static function of(AGrantChange $change, TheCredentialsHeld $held): self
    {
        return new self($change, $held);
    }

    /** What the change would come to, or came to. */
    public function change(): AGrantChange
    {
        return $this->change;
    }

    /** Every credential and grant, as they stand after. */
    public function held(): TheCredentialsHeld
    {
        return $this->held;
    }
}
