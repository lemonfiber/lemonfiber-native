<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One of a member's own acts the core says is not working right now, with what it told the household of it.
 *
 * Carries the core's sentence and remedy as they were written and nothing
 * else: no service, proof, secret or setting is ever part of it.
 */
final readonly class AnActNotWorking
{
    private function __construct(private AMembersAct $act, private WhatTheHouseholdWasTold $told) {}

    /** The act, and what the core told the household of it; words the core did not write are refused. */
    public static function said(AMembersAct $act, WhatTheHouseholdWasTold $told): self
    {
        if (! $told->wasSaid()) {
            throw RefusalSaysNothing::about('obstacle');
        }

        return new self($act, $told);
    }

    /** The act that is not working. */
    public function act(): AMembersAct
    {
        return $this->act;
    }

    /** What the core told the household of it. */
    public function told(): WhatTheHouseholdWasTold
    {
        return $this->told;
    }
}
