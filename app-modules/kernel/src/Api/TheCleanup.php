<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Library cleanup, as the stack answers it: where it stands, its proof, the idle days, the plan last drawn, what the last apply came to, and why the last plan asked for was refused.
 */
final readonly class TheCleanup
{
    private function __construct(
        private WhereCleanupStands $stands,
        private ItsProof $proof,
        private int $idleDays,
        private ACleanupPlan $plan,
        private bool $nothingMatches,
        private TheLastApply $applied,
        private string $refused,
        private bool $rehearsed,
    ) {}

    /** @param string $refused why the last plan asked for was refused, in the stack's words; empty where it was not */
    public static function reported(
        WhereCleanupStands $stands,
        ItsProof $proof,
        int $idleDays,
        ACleanupPlan $plan,
        bool $nothingMatches,
        TheLastApply $applied,
        string $refused,
        bool $rehearsed,
    ): self {
        return new self($stands, $proof, $idleDays, $plan, $nothingMatches, $applied, $refused, $rehearsed);
    }

    public function stands(): WhereCleanupStands
    {
        return $this->stands;
    }

    public function proof(): ItsProof
    {
        return $this->proof;
    }

    /** How many days without a play keep an item from being a candidate. */
    public function idleDays(): int
    {
        return $this->idleDays;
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

    public function applied(): TheLastApply
    {
        return $this->applied;
    }

    /** Why the last plan asked for was refused, in the stack's words; empty where it was not. */
    public function refused(): string
    {
        return $this->refused;
    }

    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }
}
