<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each update of a plugin a run, or putting it back, undoes; none is the common answer.
 *
 * @implements IteratorAggregate<int, AnUpdateUndone>
 */
final readonly class TheUpdatesUndone implements IteratorAggregate
{
    /** @param list<AnUpdateUndone> $updates */
    private function __construct(private array $updates) {}

    /** These, in the stack's order. */
    public static function these(AnUpdateUndone ...$updates): self
    {
        return new self(array_values($updates));
    }

    /** Whether there are none. */
    public function isEmpty(): bool
    {
        return $this->updates === [];
    }

    /** @return Traversable<int, AnUpdateUndone> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->updates);
    }
}
