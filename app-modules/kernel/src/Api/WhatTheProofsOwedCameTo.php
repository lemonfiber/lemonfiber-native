<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What the proofs owed the services an act started came to: each proof asked, each service stopped again or left running because one did not hold, and why they could not be asked or kept.
 *
 * **A proof not asked is never one owed no longer.** Why they went unasked is
 * the stack's to say, and blank where it said nothing of it.
 */
final readonly class WhatTheProofsOwedCameTo
{
    private function __construct(
        private TheProofs $proved,
        private Services $stopped,
        private TheServicesLeftRunning $unstopped,
        private string $unasked,
    ) {}

    /** As the stack wrote it; why they went unasked is blank where it said nothing of it. */
    public static function said(TheProofs $proved, Services $stopped, TheServicesLeftRunning $unstopped, string $unasked): self
    {
        return new self($proved, $stopped, $unstopped, $unasked);
    }

    /** An act that started nothing, so owed nothing a proof. */
    public static function nothing(): self
    {
        return new self(TheProofs::these(), Services::none(), TheServicesLeftRunning::these(), '');
    }

    /** Each proof owed a service it started, with what asking it came to. */
    public function proved(): TheProofs
    {
        return $this->proved;
    }

    /** Every service it started that was stopped again because a proof owed it did not hold. */
    public function stopped(): Services
    {
        return $this->stopped;
    }

    /** Every service it started that a proof owed it did not hold for and that could not be stopped again. */
    public function unstopped(): TheServicesLeftRunning
    {
        return $this->unstopped;
    }

    /** Why the proofs could not be asked, or what they came to could not be kept, in the stack's words, or blank. */
    public function unasked(): string
    {
        return $this->unasked;
    }
}
