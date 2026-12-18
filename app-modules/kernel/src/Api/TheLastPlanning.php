<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What asking for a cleanup plan last came to: the plan drawn and not yet applied, whether the plan drawn matched nothing, and why the last plan asked for was refused.
 */
final readonly class TheLastPlanning
{
    private function __construct(private ACleanupPlan $plan, private bool $nothingMatches, private string $refused) {}

    /** @param string $refused why the last plan asked for was refused, in the stack's words; empty where it was not */
    public static function cameTo(ACleanupPlan $plan, bool $nothingMatches, string $refused): self
    {
        return new self($plan, $nothingMatches, $refused);
    }

    public function plan(): ACleanupPlan
    {
        return $this->plan;
    }

    /** Whether the plan drawn last matched nothing, so there is nothing to confirm. */
    public function matchesNothing(): bool
    {
        return $this->nothingMatches;
    }

    /** Why the last plan asked for was refused, in the stack's words; empty where it was not. */
    public function refused(): string
    {
        return $this->refused;
    }
}
