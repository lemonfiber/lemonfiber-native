<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Whose credential a grant to a third-party plugin carries: a service's, or the operator's own.
 */
#[DecidesAnAct]
enum WhoseCredentialItIs: string implements AWordFromTheStack
{
    case AServices = 'service';
    case TheOperators = 'operator';

    /** A word the stack sends that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;
}
