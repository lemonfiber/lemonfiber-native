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
 * Every step after an act that did not come through, in the stack's order; none where every one did.
 *
 * @implements IteratorAggregate<int, AStepUnsettled>
 */
final readonly class TheStepsUnsettled implements Countable, IteratorAggregate
{
    /** @param list<AStepUnsettled> $these */
    private function __construct(private array $these) {}

    /** These, in the stack's order. */
    public static function these(AStepUnsettled ...$these): self
    {
        return new self(array_values($these));
    }

    /** @return Traversable<int, AStepUnsettled> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->these);
    }

    public function count(): int
    {
        return count($this->these);
    }
}
