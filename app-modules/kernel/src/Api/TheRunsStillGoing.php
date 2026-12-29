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
 * Every scheduled run that goes on after an act stopped the services, in the stack's order.
 *
 * @implements IteratorAggregate<int, ARunStillGoing>
 */
final readonly class TheRunsStillGoing implements Countable, IteratorAggregate
{
    /** @param list<ARunStillGoing> $these */
    private function __construct(private array $these) {}

    /** These, in the stack's order. */
    public static function these(ARunStillGoing ...$these): self
    {
        return new self(array_values($these));
    }

    /** @return Traversable<int, ARunStillGoing> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->these);
    }

    public function count(): int
    {
        return count($this->these);
    }
}
