<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each dashboard generated from the stack, in the order the stack answered them.
 *
 * @implements IteratorAggregate<int, AMetricsDashboard>
 */
final readonly class TheMetricsDashboards implements IteratorAggregate
{
    /** @param list<AMetricsDashboard> $dashboards */
    private function __construct(private array $dashboards) {}

    public static function these(AMetricsDashboard ...$dashboards): self
    {
        return new self(array_values($dashboards));
    }

    /** @return Traversable<int, AMetricsDashboard> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->dashboards);
    }
}
