<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each filter the announce watcher loaded, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, AnAnnounceFilter>
 */
final readonly class TheAnnounceFilters implements IteratorAggregate
{
    /** @param list<AnAnnounceFilter> $each */
    private function __construct(private array $each) {}

    public static function these(AnAnnounceFilter ...$each): self
    {
        return new self(array_values($each));
    }

    /** @return Traversable<int, AnAnnounceFilter> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->each);
    }
}
