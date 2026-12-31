<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Every capability a plugin provides that another service goes on filling until the operator chooses the plugin's.
 *
 * @implements IteratorAggregate<int, ACapabilityStillFilled>
 */
final readonly class TheCapabilitiesStillFilled implements IteratorAggregate
{
    /** @param list<ACapabilityStillFilled> $filled */
    private function __construct(private array $filled) {}

    /** These, in the stack's order. */
    public static function these(ACapabilityStillFilled ...$filled): self
    {
        return new self(array_values($filled));
    }

    /** @return Traversable<int, ACapabilityStillFilled> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->filled);
    }
}
