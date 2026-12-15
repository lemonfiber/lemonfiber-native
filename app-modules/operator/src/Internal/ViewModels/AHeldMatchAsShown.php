<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * One match held, as drawn: the release, the filter, and the key and values saying why it is held.
 */
final readonly class AHeldMatchAsShown
{
    /** @param array<string, string> $with */
    public function __construct(public string $release, public string $filter, public string $said, public array $with) {}
}
