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
 * Every title whose files putting a run back deletes, in the stack's order.
 *
 * @implements IteratorAggregate<int, ATitleDeleted>
 */
final readonly class TheTitlesDeleted implements Countable, IteratorAggregate
{
    /** @param list<ATitleDeleted> $items */
    private function __construct(private array $items) {}

    public static function of(ATitleDeleted ...$items): self
    {
        return new self(array_values($items));
    }

    /** @return Traversable<int, ATitleDeleted> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }
}
