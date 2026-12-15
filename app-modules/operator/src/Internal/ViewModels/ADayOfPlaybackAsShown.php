<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One day kept, flattened for a template: the day, how many plays and how many whole minutes were watched. */
final readonly class ADayOfPlaybackAsShown
{
    public function __construct(public string $day, public int $plays, public int $minutes) {}
}
