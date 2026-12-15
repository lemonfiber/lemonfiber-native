<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What asking a cross-seed pass came to, as drawn: its key, and why the tool did not start one; both empty where none was asked.
 */
final readonly class ASearchAskedAsShown
{
    public function __construct(public string $said, public string $why) {}
}
