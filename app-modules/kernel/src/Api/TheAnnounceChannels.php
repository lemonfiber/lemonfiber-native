<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each announce channel the watcher is on, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, AnAnnounceChannel>
 */
final readonly class TheAnnounceChannels implements IteratorAggregate
{
    /** @param list<AnAnnounceChannel> $each */
    private function __construct(private array $each) {}

    public static function these(AnAnnounceChannel ...$each): self
    {
        return new self(array_values($each));
    }

    /** @return Traversable<int, AnAnnounceChannel> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->each);
    }
}
