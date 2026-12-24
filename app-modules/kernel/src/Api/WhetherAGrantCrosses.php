<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Whether a credential crosses to a third-party plugin: granted, or waiting for the operator to grant it.
 */
#[DecidesAnAct]
enum WhetherAGrantCrosses: string implements AWordFromTheStack
{
    case Granted = 'granted';
    case Waiting = 'waiting';

    /** A word the stack sends that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
