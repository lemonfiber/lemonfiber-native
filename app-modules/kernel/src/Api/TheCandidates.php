<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each candidate of one title, one file each, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, ACleanupCandidate>
 */
final readonly class TheCandidates implements IteratorAggregate
{
    /** @param list<ACleanupCandidate> $held */
    private function __construct(private array $held) {}

    public static function these(ACleanupCandidate ...$held): self
    {
        return new self(array_values($held));
    }

    /** @return Traversable<int, ACleanupCandidate> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->held);
    }
}
