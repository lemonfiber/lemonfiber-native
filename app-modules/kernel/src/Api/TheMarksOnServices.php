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
 * Every mark the stack keeps on a service because a proof owed it did not hold, in the stack's order.
 *
 * @implements IteratorAggregate<int, AServiceMark>
 */
final readonly class TheMarksOnServices implements Countable, IteratorAggregate
{
    /** @param list<AServiceMark> $marks */
    private function __construct(private array $marks) {}

    /** These, in the stack's order; reindexed for a named spread's keys. */
    public static function these(AServiceMark ...$marks): self
    {
        return new self(array_values($marks));
    }

    /** No service is marked. */
    public static function none(): self
    {
        return new self([]);
    }

    /** @return Traversable<int, AServiceMark> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->marks);
    }

    public function count(): int
    {
        return count($this->marks);
    }
}
