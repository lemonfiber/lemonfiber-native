<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;

use function count;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Every download client a stop would stop that did not say what it is downloading, in the stack's order.
 *
 * @implements IteratorAggregate<int, AClientThatDidNotSay>
 */
final readonly class TheClientsThatDidNotSay implements Countable, IteratorAggregate
{
    /** @param list<AClientThatDidNotSay> $clients */
    private function __construct(private array $clients) {}

    public static function of(AClientThatDidNotSay ...$clients): self
    {
        return new self(array_values($clients));
    }

    /** @return Traversable<int, AClientThatDidNotSay> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->clients);
    }

    public function count(): int
    {
        return count($this->clients);
    }
}
