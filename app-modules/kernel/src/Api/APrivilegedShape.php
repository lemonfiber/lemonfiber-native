<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/**
 * A privileged shape lemonfiber writes for a plugin's service, beyond the entry every plugin's service gets.
 *
 * It decides what approving it agrees to, so one this app has no word for is
 * shown and not offered for approval.
 */
#[DecidesAnAct]
enum APrivilegedShape: string implements AWordFromTheStack
{
    case EgressGuard = 'egress-guard';

    case Render = 'render';

    /** A shape the stack names in a word this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** Why a service takes it, as a catalogue key. */
    public function neededFor(): string
    {
        return match ($this) {
            self::EgressGuard, self::Render => sprintf('plugins.shape.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
