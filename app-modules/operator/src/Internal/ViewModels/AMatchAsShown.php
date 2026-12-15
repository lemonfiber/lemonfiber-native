<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One cross-seed match, as drawn under its decision: the item, the tracker, and the key and values saying what the decision names.
 */
final readonly class AMatchAsShown
{
    /** @param array<string, string> $with */
    public function __construct(public string $item, public string $tracker, public string $said, public array $with) {}
}
