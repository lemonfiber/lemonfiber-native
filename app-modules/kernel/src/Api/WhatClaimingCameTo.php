<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * What claiming the part in front of each service an act started for the first time came to: each claim asked, each part that could not be claimed, and each part whose holder could not be checked.
 *
 * **A part that could not be claimed is stopped again** with the services
 * started with it, unless the stack names its service among those it could not
 * stop again. **A part whose holder could not be checked is left running.**
 */
final readonly class WhatClaimingCameTo
{
    private function __construct(
        private TheConnections $claimed,
        private ThePartsInFront $unclaimed,
        private ThePartsInFront $unchecked,
    ) {}

    /** As the stack wrote it. */
    public static function said(TheConnections $claimed, ThePartsInFront $unclaimed, ThePartsInFront $unchecked): self
    {
        return new self($claimed, $unclaimed, $unchecked);
    }

    /** An act that claimed nothing. */
    public static function nothing(): self
    {
        return new self(TheConnections::these(), ThePartsInFront::these(), ThePartsInFront::these());
    }

    /** Each claim asked of the part in front of a service, as a connection. */
    public function claimed(): TheConnections
    {
        return $this->claimed;
    }

    /** Each part that could not be claimed. */
    public function unclaimed(): ThePartsInFront
    {
        return $this->unclaimed;
    }

    /** Each part lemonfiber's record says it holds whose holder could not be checked, left running. */
    public function unchecked(): ThePartsInFront
    {
        return $this->unchecked;
    }
}
