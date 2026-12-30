<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function preg_replace;
use function trim;

/** A text with each run of spaces and line ends in it folded to one space, and none at either end. */
final readonly class OnOneLine
{
    private function __construct(public string $text) {}

    public static function of(string $said): self
    {
        return new self(trim((string) preg_replace('/[ \t\r\n\f\v]+/', ' ', $said)));
    }
}
