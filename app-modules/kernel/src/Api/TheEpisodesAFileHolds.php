<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * The episodes one file holds, by season and number; none for a film.
 *
 * @implements IteratorAggregate<int, WhereAnEpisodeFalls>
 */
final readonly class TheEpisodesAFileHolds implements IteratorAggregate
{
    /** @param list<WhereAnEpisodeFalls> $held */
    private function __construct(private array $held) {}

    public static function these(WhereAnEpisodeFalls ...$held): self
    {
        return new self(array_values($held));
    }

    /** @return Traversable<int, WhereAnEpisodeFalls> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->held);
    }
}
