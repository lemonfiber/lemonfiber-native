<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Ending the session this phone holds for a stack.
 */
interface SigningOut
{
    /** Ask the stack to end this session, and say whether the stack heard it. */
    public function signOut(Stack $stack, Session $session): WhatSigningOutCameTo;
}
