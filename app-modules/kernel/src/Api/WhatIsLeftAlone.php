<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function sprintf;

/** What kind of thing one declaration of the operator's leaves alone. */
enum WhatIsLeftAlone: string implements AWordFromTheStack
{
    /** A service the stack runs. */
    case Service = 'service';

    /** A file or folder the stack maintains. */
    case Path = 'path';

    /** A setting the stack would otherwise write. */
    case Setting = 'setting';

    /** A word the stack says here that this app has no word for. */
    case Something = TheWordsForSomethingElse::WORD;

    /** The catalogue key for this kind, as an operator reads it. */
    public function saidOnTheScreen(): string
    {
        return match ($this) {
            self::Service, self::Path, self::Setting => sprintf('stacks.left_alone.kind.%s', $this->value),
            self::Something => TheWordsForSomethingElse::SAID,
        };
    }
}
