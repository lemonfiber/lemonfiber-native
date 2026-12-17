<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each series a target declares that its last scrape did not hold, by its name, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, string>
 */
final readonly class TheSeriesMissing implements IteratorAggregate
{
    /** @param list<string> $named */
    private function __construct(private array $named) {}

    public static function of(string ...$named): self
    {
        return new self(array_values($named));
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->named);
    }
}
