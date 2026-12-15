<?php

declare(strict_types=1);

namespace Modules\Household\Internal\ViewModels;

/** How long ago something was, as the key a template says it with and the count beside it; an empty key where nothing was said. */
final readonly class HowLongAgoAsShown
{
    public function __construct(public string $said, public int $count) {}

    /** Whether there is anything to draw. */
    public function saysWhen(): bool
    {
        return $this->said !== '';
    }
}
