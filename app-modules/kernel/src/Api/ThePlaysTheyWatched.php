<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * What a member watched, newest first.
 *
 * @implements IteratorAggregate<int, APlayTheyWatched>
 */
final readonly class ThePlaysTheyWatched implements IteratorAggregate
{
    /** @param list<APlayTheyWatched> $plays */
    private function __construct(private array $plays) {}

    public static function these(APlayTheyWatched ...$plays): self
    {
        return new self(array_values($plays));
    }

    /** @return Traversable<int, APlayTheyWatched> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->plays);
    }
}
