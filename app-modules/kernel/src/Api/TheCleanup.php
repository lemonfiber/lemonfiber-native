<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * Library cleanup, as the stack answers it: where it stands, its proof, the idle days, what asking for a plan last came to and what the last apply came to.
 */
final readonly class TheCleanup
{
    private function __construct(
        private WhereCleanupStands $stands,
        private ItsProof $proof,
        private int $idleDays,
        private TheLastPlanning $planning,
        private TheLastApply $applied,
        private bool $rehearsed,
    ) {}

    public static function reported(
        WhereCleanupStands $stands,
        ItsProof $proof,
        int $idleDays,
        TheLastPlanning $planning,
        TheLastApply $applied,
        bool $rehearsed,
    ): self {
        return new self($stands, $proof, $idleDays, $planning, $applied, $rehearsed);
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

    public function planning(): TheLastPlanning
    {
        return $this->planning;
    }

    public function applied(): TheLastApply
    {
        return $this->applied;
    }

    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }
}
