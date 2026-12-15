<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each announce match held rather than grabbed, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, AHeldMatch>
 */
final readonly class TheHeldMatches implements IteratorAggregate
{
    /** @param list<AHeldMatch> $each */
    private function __construct(private array $each) {}

    public static function these(AHeldMatch ...$each): self
    {
        return new self(array_values($each));
    }

    /** @return Traversable<int, AHeldMatch> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->each);
    }
}
