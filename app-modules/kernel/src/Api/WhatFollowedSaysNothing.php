<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use InvalidArgumentException;

use function sprintf;

/** Something that followed an act arrived without what an operator needs to act on it. */
final class WhatFollowedSaysNothing extends InvalidArgumentException
{
    public static function about(string $field): self
    {
        return new self(sprintf('Something that followed an act arrived with its `%s` blank, so a screen would show an operator an empty line.', $field));
    }
}
