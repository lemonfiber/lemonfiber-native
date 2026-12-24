<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * Who produced a credential, which decides who fixes a failing one.
 *
 * One the operator supplied comes from an account they hold somewhere else;
 * one a service minted is that service's; one lemonfiber minted is lemonfiber's.
 */
enum WhoMadeACredential: string implements AWordFromTheStack
{
    /** The operator supplied it, from an account they hold elsewhere. */
    case Operator = 'operator';

    /** The service minted it for itself. */
    case Service = 'service';

    /** lemonfiber minted it, because the service offers nothing durable to read. */
    case Lemonfiber = 'lemonfiber';

    /** A maker the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Operator, self::Service, self::Lemonfiber => sprintf('stacks.credentials.origin.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
