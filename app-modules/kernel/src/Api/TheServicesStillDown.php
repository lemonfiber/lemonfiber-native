<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each service an update stopped for its backup and did not start again, in the stack's order.
 *
 * @implements IteratorAggregate<int, AServiceStillDown>
 */
final readonly class TheServicesStillDown implements IteratorAggregate
{
    /** @param list<AServiceStillDown> $services */
    private function __construct(private array $services) {}

    /** Each of them, in order. */
    public static function these(AServiceStillDown ...$services): self
    {
        return new self(array_values($services));
    }

    /** @return Traversable<int, AServiceStillDown> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->services);
    }
}
