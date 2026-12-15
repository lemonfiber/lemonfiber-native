<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What a replayed line came to, as drawn: the decision's key and values, and why each filter passed it over.
 */
final readonly class AReplayAsShown
{
    /**
     * @param array<string, string>    $with
     * @param list<APassedOverAsShown> $passedOver
     */
    public function __construct(public string $said, public array $with, public string $tone, public array $passedOver) {}
}
