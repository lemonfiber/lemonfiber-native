<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_any;
use function array_filter;
use function array_values;

use ArrayIterator;

use function count;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Each move in place and each plugin update an act tried, in the stack's order.
 *
 * @implements IteratorAggregate<int, WhatBecameOfAMoveInPlace>
 */
final readonly class WhatBecameOfTheMovesInPlace implements Countable, IteratorAggregate
{
    /** @param list<WhatBecameOfAMoveInPlace> $moves */
    private function __construct(private array $moves) {}

    /** No move tried. */
    public static function none(): self
    {
        return new self([]);
    }

    /** Each move, in order. */
    public static function these(WhatBecameOfAMoveInPlace ...$moves): self
    {
        return new self(array_values($moves));
    }

    /** The ones that update a plugin installed already. */
    public function updates(): self
    {
        return new self(array_values(array_filter($this->moves, static fn(WhatBecameOfAMoveInPlace $went): bool => $went->move()->installed()->isInstalled())));
    }

    /** The ones that move a part in place. */
    public function inPlace(): self
    {
        return new self(array_values(array_filter($this->moves, static fn(WhatBecameOfAMoveInPlace $went): bool => ! $went->move()->installed()->isInstalled())));
    }

    /** Whether any of them was taken. */
    public function anyTaken(): bool
    {
        return array_any($this->moves, static fn(WhatBecameOfAMoveInPlace $went): bool => $went->wasTaken());
    }

    /** @return Traversable<int, WhatBecameOfAMoveInPlace> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->moves);
    }

    public function count(): int
    {
        return count($this->moves);
    }
}
