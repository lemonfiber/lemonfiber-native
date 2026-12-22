<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use InvalidArgumentException;

/**
 * A curator's id arrived blank, so nothing could be asked for by it.
 */
final class CuratorIdIsBlank extends InvalidArgumentException
{
    /** One was expected and there was nothing in it. */
    public static function whereOneWasExpected(): self
    {
        return new self('A curator\'s id arrived blank, and what it holds cannot be asked for by it.');
    }
}
