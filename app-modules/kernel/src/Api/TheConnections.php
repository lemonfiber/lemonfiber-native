<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;

use function count;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Connections the stack reported apart from a wiring run, each as a run's connection is: the claims a first start asked, or what a reset could not put back, in the stack's order.
 *
 * @implements IteratorAggregate<int, AConnection>
 */
final readonly class TheConnections implements Countable, IteratorAggregate
{
    /** @param list<AConnection> $connections */
    private function __construct(private array $connections) {}

    /** These, in the stack's order; reindexed for a named spread's keys. */
    public static function these(AConnection ...$connections): self
    {
        return new self(array_values($connections));
    }

    /** @return Traversable<int, AConnection> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->connections);
    }

    public function count(): int
    {
        return count($this->connections);
    }
}
