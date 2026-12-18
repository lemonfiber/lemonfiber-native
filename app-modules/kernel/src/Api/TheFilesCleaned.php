<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each file the last apply asked a curator to remove, and what that came to.
 *
 * @implements IteratorAggregate<int, AFileCleaned>
 */
final readonly class TheFilesCleaned implements IteratorAggregate
{
    /** @param list<AFileCleaned> $held */
    private function __construct(private array $held) {}

    public static function these(AFileCleaned ...$held): self
    {
        return new self(array_values($held));
    }

    /** @return Traversable<int, AFileCleaned> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->held);
    }
}
