<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * Every cross-seed match of one decision, as drawn: the group's key, how many, and each match.
 */
final readonly class AMatchGroupAsShown
{
    /** @param list<AMatchAsShown> $matches */
    public function __construct(public string $said, public int $count, public array $matches) {}
}
