<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Every service outside the forms a guard watched that still has the lost data location mounted, in the stack's order.
 *
 * @implements IteratorAggregate<int, AServiceNotGuarded>
 */
final readonly class TheServicesNotGuarded implements IteratorAggregate
{
    /** @param list<AServiceNotGuarded> $these */
    private function __construct(private array $these) {}

    /** These, in the stack's order. */
    public static function these(AServiceNotGuarded ...$these): self
    {
        return new self(array_values($these));
    }

    /** @return Traversable<int, AServiceNotGuarded> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->these);
    }
}
