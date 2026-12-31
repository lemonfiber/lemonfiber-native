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
 * Every service a start brought up that did not stay up, in the stack's order.
 *
 * @implements IteratorAggregate<int, AServiceThatDidNotStayUp>
 */
final readonly class TheServicesThatDidNotStayUp implements Countable, IteratorAggregate
{
    /** @param list<AServiceThatDidNotStayUp> $items */
    private function __construct(private array $items) {}

    public static function of(AServiceThatDidNotStayUp ...$items): self
    {
        return new self(array_values($items));
    }

    /** @return Traversable<int, AServiceThatDidNotStayUp> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }
}
