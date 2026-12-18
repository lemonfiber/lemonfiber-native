<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each dashboard generated from the stack, in the order the stack answered them, who draws them, and why none has an address where the stack says.
 *
 * @implements IteratorAggregate<int, AMetricsDashboard>
 */
final readonly class TheMetricsDashboards implements IteratorAggregate
{
    /** @param list<AMetricsDashboard> $dashboards */
    private function __construct(private WhoDrawsTheDashboards $renderer, private string $unaddressed, private array $dashboards) {}

    /** The dashboards, with the stack's words on why none carries an address, or empty where it said nothing of it. */
    public static function drawnBy(WhoDrawsTheDashboards $renderer, string $unaddressed, AMetricsDashboard ...$dashboards): self
    {
        return new self($renderer, $unaddressed, array_values($dashboards));
    }

    public function renderer(): WhoDrawsTheDashboards
    {
        return $this->renderer;
    }

    /** Why no dashboard carries an address and how to serve the web console so each does, in the stack's words, or empty where it said nothing of it. */
    public function whyUnaddressed(): string
    {
        return $this->unaddressed;
    }

    /** @return Traversable<int, AMetricsDashboard> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->dashboards);
    }
}
