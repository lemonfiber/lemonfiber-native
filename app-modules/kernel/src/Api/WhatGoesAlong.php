<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Every capability a choice of filler takes along: filled by the service chosen as well, in the same act.
 *
 * @implements IteratorAggregate<int, AFilledAlong>
 */
final readonly class WhatGoesAlong implements IteratorAggregate
{
    /** @param list<AFilledAlong> $along */
    private function __construct(private array $along) {}

    /** These, in the stack's order. */
    public static function these(AFilledAlong ...$along): self
    {
        return new self(array_values($along));
    }

    /** @return Traversable<int, AFilledAlong> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->along);
    }
}
