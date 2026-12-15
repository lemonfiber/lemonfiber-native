<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each indexer a cross-seed pass asked, with how it answered, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, AnIndexerAsked>
 */
final readonly class TheIndexersAsked implements IteratorAggregate
{
    /** @param list<AnIndexerAsked> $each */
    private function __construct(private array $each) {}

    public static function these(AnIndexerAsked ...$each): self
    {
        return new self(array_values($each));
    }

    /** @return Traversable<int, AnIndexerAsked> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->each);
    }
}
