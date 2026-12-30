<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** One step after an act that did not come through, while the act itself held: what it is, why, and what to do about it, in the stack's words. */
final readonly class AStepUnsettled
{
    private function __construct(private string $step, private string $why, private Remedy $remedy) {}

    /** As the stack said it; a blank step or a blank reason is refused. */
    public static function said(string $step, string $why, Remedy $remedy): self
    {
        foreach (['step' => $step, 'why' => $why] as $which => $said) {
            if (trim($said) === '') {
                throw WhatFollowedSaysNothing::about($which);
            }
        }

        return new self(trim($step), trim($why), $remedy);
    }

    public function step(): string
    {
        return $this->step;
    }

    public function why(): string
    {
        return $this->why;
    }

    public function remedy(): Remedy
    {
        return $this->remedy;
    }
}
