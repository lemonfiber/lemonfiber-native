<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** One capability a plugin provides that another service goes on filling: both sides of it, and whether the one that fills it runs. */
final readonly class ACapabilityStillFilledAsShown
{
    /** @param ?ALineToSay $runs what is said of whether the one that fills it runs, or empty where it does */
    public function __construct(public string $capability, public ALineToSay $said, public ?ALineToSay $runs) {}
}
