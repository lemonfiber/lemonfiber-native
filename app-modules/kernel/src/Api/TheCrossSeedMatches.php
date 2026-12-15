<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each match a cross-seed pass decided for one item, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, ACrossSeedMatch>
 */
final readonly class TheCrossSeedMatches implements IteratorAggregate
{
    /** @param list<ACrossSeedMatch> $each */
    private function __construct(private array $each) {}

    public static function these(ACrossSeedMatch ...$each): self
    {
        return new self(array_values($each));
    }

    /** @return Traversable<int, ACrossSeedMatch> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->each);
    }
}
