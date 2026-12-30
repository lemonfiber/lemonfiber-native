<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** A size, flattened for a template: the catalogue key it is said with, and what fills it. */
final readonly class ASizeAsShown
{
    /** @param array<string, int> $filling */
    public function __construct(
        public string $said,
        public array $filling,
    ) {}
}
