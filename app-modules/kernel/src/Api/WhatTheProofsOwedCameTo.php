<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function count;

/**
 * What an act that started services came to for them: what claiming the part in front of each came to, each proof asked, each service stopped again or left running because it could not be, and why the proofs could not be asked or kept.
 *
 * **A proof not asked is never one owed no longer.** Why they went unasked is
 * the stack's to say, and blank where it said nothing of it. **A service left
 * running is never one stopped again**, whichever part or proof it was
 * stopped for.
 */
final readonly class WhatTheProofsOwedCameTo
{
    private function __construct(
        private TheProofs $proved,
        private Services $stopped,
        private TheServicesLeftRunning $unstopped,
        private string $unasked,
        private WhatClaimingCameTo $claims,
    ) {}

    /** As the stack wrote it; why they went unasked is blank where it said nothing of it. */
    public static function said(TheProofs $proved, Services $stopped, TheServicesLeftRunning $unstopped, string $unasked): self
    {
        return new self($proved, $stopped, $unstopped, $unasked, WhatClaimingCameTo::nothing());
    }

    /** An act that started nothing, so owed nothing a proof. */
    public static function nothing(): self
    {
        return self::said(TheProofs::these(), Services::none(), TheServicesLeftRunning::these(), '');
    }

    /** The same, with what claiming the part in front of each service it started came to. */
    public function claiming(WhatClaimingCameTo $claims): self
    {
        return new self($this->proved, $this->stopped, $this->unstopped, $this->unasked, $claims);
    }

    /** What claiming the part in front of each service it started came to. */
    public function claims(): WhatClaimingCameTo
    {
        return $this->claims;
    }

    /** Each proof owed a service it started, with what asking it came to. */
    public function proved(): TheProofs
    {
        return $this->proved;
    }

    /** Every service it started that was stopped again because a proof owed it did not hold or a part in front of it could not be claimed. */
    public function stopped(): Services
    {
        return $this->stopped;
    }

    /** Every service it started that could not be stopped again where it should have been. */
    public function unstopped(): TheServicesLeftRunning
    {
        return $this->unstopped;
    }

    /** Whether the stack names this service among those it could not stop again. */
    public function leftRunning(ServiceId $service): bool
    {
        foreach ($this->unstopped as $left) {
            if ($left->service()->named() === $service->named()) {
                return true;
            }
        }

        return false;
    }

    /** Why the proofs could not be asked, or what they came to could not be kept, in the stack's words, or blank. */
    public function unasked(): string
    {
        return $this->unasked;
    }

    /** Whether every service it started came out as it should: each part claimed, each proof asked, and none stopped again or left running where it should not. */
    public function heldThroughout(): bool
    {
        return $this->unasked === ''
            && $this->stopped->isEmpty()
            && count($this->unstopped) === 0
            && count($this->claims->unclaimed()) === 0;
    }
}
