<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each item a cross-seed pass matched, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, AMatchedItem>
 */
final readonly class TheMatchedItems implements IteratorAggregate
{
    /** @param list<AMatchedItem> $each */
    private function __construct(private array $each) {}

    public static function these(AMatchedItem ...$each): self
    {
        return new self(array_values($each));
    }

    /** @return Traversable<int, AMatchedItem> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->each);
    }
}
