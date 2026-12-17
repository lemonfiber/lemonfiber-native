<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each service in the stack, scraped or unmonitored, in the order the stack answered them.
 *
 * @implements IteratorAggregate<int, AMetricsTarget>
 */
final readonly class TheMetricsTargets implements IteratorAggregate
{
    /** @param list<AMetricsTarget> $targets */
    private function __construct(private array $targets) {}

    public static function these(AMetricsTarget ...$targets): self
    {
        return new self(array_values($targets));
    }

    /** @return Traversable<int, AMetricsTarget> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->targets);
    }
}
