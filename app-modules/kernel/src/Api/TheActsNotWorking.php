<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_key_exists;
use function count;

use Countable;

/**
 * Every one of a member's own acts the core says is not working right now, each with what it told the household.
 *
 * **An act it does not name is working, as far as this app is told.** Asked
 * of one it names, it answers the core's words; of any other, that the core
 * said nothing, so nothing is drawn.
 */
final readonly class TheActsNotWorking implements Countable
{
    /** @param array<string, WhatTheHouseholdWasTold> $told by the act's word */
    private function __construct(private array $told) {}

    /** The core named no act. */
    public static function none(): self
    {
        return new self([]);
    }

    /** These acts, each with what the core told the household of it; an act named twice keeps the last. */
    public static function these(AnActNotWorking ...$acts): self
    {
        $told = [];

        foreach ($acts as $act) {
            $told[$act->act()->value] = $act->told();
        }

        return new self($told);
    }

    /** What the core told the household of this act, or that it said nothing, where it names it not. */
    public function whatIsSaidOf(AMembersAct $act): WhatTheHouseholdWasTold
    {
        return array_key_exists($act->value, $this->told) ? $this->told[$act->value] : WhatTheHouseholdWasTold::nothing();
    }

    public function count(): int
    {
        return count($this->told);
    }
}
