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
 * Parts in front of the services an act started, each with the adapter asked and the stack's reason, in the stack's order.
 *
 * @implements IteratorAggregate<int, APartInFront>
 */
final readonly class ThePartsInFront implements Countable, IteratorAggregate
{
    /** @param list<APartInFront> $parts */
    private function __construct(private array $parts) {}

    /** These, in the stack's order; reindexed for a named spread's keys. */
    public static function these(APartInFront ...$parts): self
    {
        return new self(array_values($parts));
    }

    /** @return Traversable<int, APartInFront> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->parts);
    }

    public function count(): int
    {
        return count($this->parts);
    }
}
