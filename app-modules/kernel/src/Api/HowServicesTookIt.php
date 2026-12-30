<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_any;
use function array_filter;
use function array_values;

use ArrayIterator;

use function count;

use IteratorAggregate;
use Traversable;

/**
 * What became of every service an applied update touched, and what it came to for each service it started for the first time.
 *
 * A type rather than an array, and the place the counting lives. The
 * requirement refuses a single *failed*, and the pressure to flatten comes from
 * the summary line rather than from the rows: a screen needs to open with one
 * sentence, and the cheapest one to write is *it failed*. Answering *did
 * everything arrive* here means the rows keep all four endings and the headline
 * is a separate question rather than a lossy version of them.
 *
 * @implements IteratorAggregate<int, HowAServiceTookIt>
 */
final readonly class HowServicesTookIt implements IteratorAggregate
{
    /** @param list<HowAServiceTookIt> $services */
    private function __construct(private array $services, private WhatTheProofsOwedCameTo $proofs, private Services $stoppedAgain, private TheServicesStillDown $stillDown, private WhyTheStackIsNotBack $halted) {}

    /**
     * What the stack reported, in the order it reported it.
     *
     * Reindexed rather than taken as it arrives: a variadic collected from
     * named arguments carries their names as keys, so being variadic is not the
     * same claim as being a list.
     */
    public static function these(HowAServiceTookIt ...$services): self
    {
        return new self(array_values($services), WhatTheProofsOwedCameTo::nothing(), Services::none(), TheServicesStillDown::these(), WhyTheStackIsNotBack::itIs());
    }

    /** Nothing has been applied, which is every stack that has not taken one. */
    public static function none(): self
    {
        return new self([], WhatTheProofsOwedCameTo::nothing(), Services::none(), TheServicesStillDown::these(), WhyTheStackIsNotBack::itIs());
    }

    /** The same, with what the update came to for each service it started for the first time. */
    public function proving(WhatTheProofsOwedCameTo $proofs): self
    {
        return new self($this->services, $proofs, $this->stoppedAgain, $this->stillDown, $this->halted);
    }

    /** The same, with each service the update started and stopped again because it did not run before. */
    public function stoppingAgain(Services $services): self
    {
        return new self($this->services, $this->proofs, $services, $this->stillDown, $this->halted);
    }

    /** The same, with each service it stopped for its backup and did not start again. */
    public function leavingDown(TheServicesStillDown $services): self
    {
        return new self($this->services, $this->proofs, $this->stoppedAgain, $services, $this->halted);
    }

    /** Each service it stopped for its backup and did not start again, with why. */
    public function stillDown(): TheServicesStillDown
    {
        return $this->stillDown;
    }

    /** Each service the update started and stopped again because it did not run before. */
    public function stoppedAgain(): Services
    {
        return $this->stoppedAgain;
    }

    /** What the update came to for each service it started for the first time: the claims, the proofs, and what was stopped again or left running. */
    public function proofs(): WhatTheProofsOwedCameTo
    {
        return $this->proofs;
    }

    /**
     * Only the services that are not where the operator wanted them.
     *
     * The rows worth leading with. Which of the three ways each failed stays on
     * the row, because that is the whole of it — this narrows the list
     * without flattening what is in it.
     */
    public function thatDidNotArrive(): self
    {
        return new self(array_values(array_filter(
            $this->services,
            static fn(HowAServiceTookIt $service): bool => ! $service->ending()->arrived(),
        )), $this->proofs, $this->stoppedAgain, $this->stillDown, $this->halted);
    }

    /**
     * Whether any service is in a state the stack cannot vouch for.
     *
     * Apart from the question above because it is a different sentence to say:
     * *some did not come back* is something to fix, and *the stack does not
     * know what some are doing* is something to go and look at.
     */
    public function anythingUnanswered(): bool
    {
        return array_any($this->services, fn(HowAServiceTookIt $service): bool => $service->ending()->leftUnanswered());
    }

    public function count(): int
    {
        return count($this->services);
    }

    public function isEmpty(): bool
    {
        return $this->services === [];
    }

    /** @return Traversable<int, HowAServiceTookIt> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->services);
    }

    /** The same, where the stack is not as the update found it: it stopped part way, or would not start again afterwards. */
    public function halting(WhyTheStackIsNotBack $why): self
    {
        return new self($this->services, $this->proofs, $this->stoppedAgain, $this->stillDown, $why);
    }

    /** Why the stack is not as the update found it and what to do, in its words, or blank where it is. */
    public function whyItHalted(): string
    {
        return $this->halted->why();
    }

    /** Whether every service it touched arrived and answers, the stack is up again and every service it started came out as it should. */
    public function heldThroughout(): bool
    {
        return $this->halted->isBack()
            && [...$this->stillDown] === []
            && $this->thatDidNotArrive()->isEmpty()
            && ! $this->anythingUnanswered()
            && $this->proofs->heldThroughout();
    }
}
