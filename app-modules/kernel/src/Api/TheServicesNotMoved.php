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
 * Every service an act was to stop or start and could not, or that did not become healthy after it, in the stack's order.
 *
 * @implements IteratorAggregate<int, AServiceNotMoved>
 */
final readonly class TheServicesNotMoved implements Countable, IteratorAggregate
{
    /** @param list<AServiceNotMoved> $these */
    private function __construct(private array $these) {}

    /** These, in the stack's order. */
    public static function these(AServiceNotMoved ...$these): self
    {
        return new self(array_values($these));
    }

    /** @return Traversable<int, AServiceNotMoved> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->these);
    }

    public function count(): int
    {
        return count($this->these);
    }
}
