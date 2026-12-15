<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each credential a tool holds, under the name of whoever holds it, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, ANamedCredential>
 */
final readonly class TheNamedCredentials implements IteratorAggregate
{
    /** @param list<ANamedCredential> $each */
    private function __construct(private array $each) {}

    public static function these(ANamedCredential ...$each): self
    {
        return new self(array_values($each));
    }

    /** @return Traversable<int, ANamedCredential> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->each);
    }
}
