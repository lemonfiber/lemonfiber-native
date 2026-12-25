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
 * Every service an act started, or a stop of a part it could not claim back, left running because it could not be stopped again, in the stack's order.
 *
 * @implements IteratorAggregate<int, AServiceLeftRunning>
 */
final readonly class TheServicesLeftRunning implements Countable, IteratorAggregate
{
    /** @param list<AServiceLeftRunning> $services */
    private function __construct(private array $services) {}

    /** These, in the stack's order; reindexed for a named spread's keys. */
    public static function these(AServiceLeftRunning ...$services): self
    {
        return new self(array_values($services));
    }

    /** @return Traversable<int, AServiceLeftRunning> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->services);
    }

    public function count(): int
    {
        return count($this->services);
    }
}
