<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each title a cleanup plan holds candidates of, whole, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, ATitleToCleanUp>
 */
final readonly class TheTitlesToCleanUp implements IteratorAggregate
{
    /** @param list<ATitleToCleanUp> $held */
    private function __construct(private array $held) {}

    public static function these(ATitleToCleanUp ...$held): self
    {
        return new self(array_values($held));
    }

    /** @return Traversable<int, ATitleToCleanUp> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->held);
    }
}
