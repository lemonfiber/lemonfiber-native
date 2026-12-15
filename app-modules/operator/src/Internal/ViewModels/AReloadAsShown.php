<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What reading the filters again came to, as drawn: its key and the words it is said with; empty where none was asked.
 */
final readonly class AReloadAsShown
{
    /** @param array<string, string> $with */
    public function __construct(public string $said, public array $with) {}
}
