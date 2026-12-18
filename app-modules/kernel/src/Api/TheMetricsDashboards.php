<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each dashboard generated from the stack, in the order the stack answered them, and who draws them.
 *
 * @implements IteratorAggregate<int, AMetricsDashboard>
 */
final readonly class TheMetricsDashboards implements IteratorAggregate
{
    /** @param list<AMetricsDashboard> $dashboards */
    private function __construct(private WhoDrawsTheDashboards $renderer, private array $dashboards) {}

    public static function drawnBy(WhoDrawsTheDashboards $renderer, AMetricsDashboard ...$dashboards): self
    {
        return new self($renderer, array_values($dashboards));
    }

    public function renderer(): WhoDrawsTheDashboards
    {
        return $this->renderer;
    }

    /** @return Traversable<int, AMetricsDashboard> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->dashboards);
    }
}
