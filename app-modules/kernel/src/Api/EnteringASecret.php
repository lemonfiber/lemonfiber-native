<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Entering the value of a secret a service held back waits for, once, and following what it comes to.
 *
 * Nothing it answers carries the value.
 */
interface EnteringASecret
{
    /**
     * Enter the value, spending it on the one exchange.
     *
     * @return WhatBecameOfTheWork<TheSecretAsEntered>
     */
    public function enter(Stack $stack, Session $session, ASecretToEnter $secret): WhatBecameOfTheWork;

    /**
     * What became of entering it, by the handle it answered.
     *
     * @return WhatBecameOfTheWork<TheSecretAsEntered>
     */
    public function whatBecameOf(Stack $stack, Session $session, Job $job): WhatBecameOfTheWork;
}
