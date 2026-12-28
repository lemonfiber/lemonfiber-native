<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * An update of a plugin that is undone, or can be: the versions it goes between, and what becomes of the data of each service.
 *
 * @implements IteratorAggregate<int, AServiceGoingBack>
 */
final readonly class AnUpdateUndone implements IteratorAggregate
{
    /** @param list<AServiceGoingBack> $services */
    private function __construct(private APluginId $plugin, private string $from, private string $to, private array $services) {}

    /** The plugin, the version it goes back from, the one it goes back to, and each service of the latter, in the stack's order. */
    public static function of(APluginId $plugin, string $from, string $to, AServiceGoingBack ...$services): self
    {
        return new self($plugin, $from, $to, array_values($services));
    }

    /** The plugin. */
    public function plugin(): APluginId
    {
        return $this->plugin;
    }

    /** The version it goes back from. */
    public function from(): string
    {
        return $this->from;
    }

    /** The version it goes back to. */
    public function to(): string
    {
        return $this->to;
    }

    /** @return Traversable<int, AServiceGoingBack> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->services);
    }
}
