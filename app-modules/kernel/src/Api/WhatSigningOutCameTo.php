<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Whether the stack heard a sign-out, which is what the person is told after it.
 */
enum WhatSigningOutCameTo: string
{
    /** The stack answered, ending the session or saying it held none. */
    case Heard = 'heard';

    /** Nothing that could end the session answered, so it keeps working until it runs out. */
    case Unheard = 'unheard';
}
