<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * What somebody has to do or avoid because of a release, a paragraph each; most releases ask nothing.
 *
 * @implements IteratorAggregate<int, string>
 */
final readonly class WhatAReleaseAsks implements IteratorAggregate
{
    /** @param list<string> $paragraphs */
    private function __construct(private array $paragraphs) {}

    /** These paragraphs, in the stack's words and its order. */
    public static function these(string ...$paragraphs): self
    {
        return new self(array_values($paragraphs));
    }

    /** @return Traversable<int, string> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->paragraphs);
    }
}
