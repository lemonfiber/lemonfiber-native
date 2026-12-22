<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * A mark the stack keeps on a service because a proof owed it did not hold: stopped again, or left running because it could not be stopped.
 *
 * The proofs the mark names, and why a service left running could not be
 * stopped, reach the operator alone. Where the stack did not give them, they
 * are held back, which says nothing of whether any proof held.
 */
final readonly class AMarkOnAService
{
    private function __construct(
        private ServiceId $service,
        private bool $leftRunning,
        private string $because,
        private ?TheProofs $proofs,
    ) {}

    /** A service the stack stopped again, its proofs held back until {@see naming()} is told them. */
    public static function stoppedAgain(ServiceId $service): self
    {
        return new self($service, leftRunning: false, because: '', proofs: null);
    }

    /** A service the stack could not stop again, with why where it said, its proofs held back until {@see naming()} is told them. */
    public static function leftRunning(ServiceId $service, string $because): self
    {
        return new self($service, leftRunning: true, because: trim($because), proofs: null);
    }

    /** The same mark, naming these proofs, which may be none. */
    public function naming(TheProofs $proofs): self
    {
        return new self($this->service, leftRunning: $this->leftRunning, because: $this->because, proofs: $proofs);
    }

    /** The service marked. */
    public function service(): ServiceId
    {
        return $this->service;
    }

    /** Whether it is still running, because it could not be stopped again. */
    public function isLeftRunning(): bool
    {
        return $this->leftRunning;
    }

    /** Why it could not be stopped, in the stack's words; blank where it was stopped again or the stack did not say. */
    public function because(): string
    {
        return $this->because;
    }

    /** Whether the stack held the proofs back. */
    public function isHeldBack(): bool
    {
        return ! $this->proofs instanceof TheProofs;
    }

    /** The proofs the mark names, each with what it came to; none where the stack held them back. */
    public function proofs(): TheProofs
    {
        return $this->proofs ?? TheProofs::these();
    }
}
