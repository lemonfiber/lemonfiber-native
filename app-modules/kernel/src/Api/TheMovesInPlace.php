<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_filter;
use function array_values;

use ArrayIterator;

use function count;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * The moves in place and the plugin updates on offer, in the stack's order.
 *
 * @implements IteratorAggregate<int, AMoveInPlace>
 */
final readonly class TheMovesInPlace implements Countable, IteratorAggregate
{
    /** @param list<AMoveInPlace> $moves */
    private function __construct(private array $moves) {}

    /** No move on offer. */
    public static function none(): self
    {
        return new self([]);
    }

    /** Each move, in order. */
    public static function these(AMoveInPlace ...$moves): self
    {
        return new self(array_values($moves));
    }

    /** The ones the stack would take, which leaves out a plugin with a step it refuses. */
    public function takeable(): self
    {
        return new self(array_values(array_filter($this->moves, static fn(AMoveInPlace $move): bool => ! $move->installed()->steps()->areRefused())));
    }

    /** Those the stack names and will not take, a step of each being refused. */
    public function refused(): self
    {
        return new self(array_values(array_filter($this->moves, static fn(AMoveInPlace $move): bool => $move->installed()->steps()->areRefused())));
    }

    /** The ones that update a plugin installed already. */
    public function updates(): self
    {
        return new self(array_values(array_filter($this->moves, static fn(AMoveInPlace $move): bool => $move->installed()->isInstalled())));
    }

    /** The ones that move a part in place. */
    public function inPlace(): self
    {
        return new self(array_values(array_filter($this->moves, static fn(AMoveInPlace $move): bool => ! $move->installed()->isInstalled())));
    }

    /** The service of each, in order. */
    public function services(): Services
    {
        $services = [];

        foreach ($this->moves as $move) {
            $services[] = $move->service();
        }

        return Services::these(...$services);
    }

    /** Each service they move in a way nothing puts back. */
    public function permanent(): Services
    {
        $permanent = [];

        foreach ($this->moves as $move) {
            foreach ($move->installed()->steps()->permanent() as $service) {
                $permanent[] = $service;
            }
        }

        return Services::these(...$permanent);
    }

    /** Whether there are none. */
    public function isEmpty(): bool
    {
        return $this->moves === [];
    }

    /** What their installs all ask apart from the offer, in order. */
    public function asks(): WhatIsApprovedApart
    {
        $asks = WhatIsApprovedApart::nothing();

        foreach ($this->moves as $move) {
            $asks = $asks->and($move->asks());
        }

        return $asks;
    }

    /** @return Traversable<int, AMoveInPlace> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->moves);
    }

    public function count(): int
    {
        return count($this->moves);
    }
}
