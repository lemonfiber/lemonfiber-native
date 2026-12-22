<?php

declare(strict_types=1);

namespace Modules\Household\Internal\ViewModels;

use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\TheActsNotWorking;

/**
 * Whether an act a member is offered is not working right now, in the core's words, and what to do about it.
 *
 * The core's sentence and remedy are text and never looked up, so they are
 * drawn as they were written. An act the core does not name says nothing.
 */
final readonly class WhatIsNotWorkingNow
{
    private function __construct(public string $said, public string $remedy) {}

    /** What the core said of this act, or nothing where it named it not. */
    public static function of(TheActsNotWorking $acts, AMembersAct $act): self
    {
        $told = $acts->whatIsSaidOf($act);

        return new self($told->sentence(), $told->remedy());
    }

    /** Whether there is anything to say. */
    public function isSaid(): bool
    {
        return $this->said !== '';
    }
}
