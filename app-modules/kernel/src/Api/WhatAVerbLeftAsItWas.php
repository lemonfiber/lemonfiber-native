<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * What a verb left running: each container left over, each service running outside its fence, each scheduled run that goes on until it ends by itself, and what the household misses because the stack's pass service was taken away.
 *
 * @implements IteratorAggregate<int, AContainerLeftOver>
 */
final readonly class WhatAVerbLeftAsItWas implements IteratorAggregate
{
    /** @param list<AContainerLeftOver> $leftOver */
    private function __construct(private array $leftOver, private Services $outsideTheirFence, private string $unwatched, private TheRunsStillGoing $stillGoing) {}

    /** These containers left over, in the stack's order. */
    public static function these(AContainerLeftOver ...$leftOver): self
    {
        return new self(array_values($leftOver), Services::none(), '', TheRunsStillGoing::these());
    }

    /** What the household misses, in the stack's words or empty where it misses nothing, and these containers left over. */
    public static function missing(string $said, AContainerLeftOver ...$leftOver): self
    {
        return new self(array_values($leftOver), Services::none(), $said, TheRunsStillGoing::these());
    }

    /** The same, with each service left running outside its fence. */
    public function outsideTheirFence(Services $services): self
    {
        return new self($this->leftOver, $services, $this->unwatched, $this->stillGoing);
    }

    /** The same, with each scheduled run that goes on. */
    public function goingOn(TheRunsStillGoing $runs): self
    {
        return new self($this->leftOver, $this->outsideTheirFence, $this->unwatched, $runs);
    }

    /** Each scheduled run that goes on until it ends by itself. */
    public function stillGoing(): TheRunsStillGoing
    {
        return $this->stillGoing;
    }

    /** Each service left running outside its fence. */
    public function runningOutsideTheirFence(): Services
    {
        return $this->outsideTheirFence;
    }

    /** What the household misses because the stack's pass service was taken away, in the stack's words, or empty. */
    public function whatTheHouseholdMisses(): string
    {
        return $this->unwatched;
    }

    /** @return Traversable<int, AContainerLeftOver> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->leftOver);
    }
}
