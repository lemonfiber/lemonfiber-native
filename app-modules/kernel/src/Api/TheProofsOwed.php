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
 * Every proof a plugin owes, in the stack's order.
 *
 * None is an answer: a plugin whose every service started at install owes none.
 *
 * @implements IteratorAggregate<int, AProofOwed>
 */
final readonly class TheProofsOwed implements Countable, IteratorAggregate
{
    /** @param list<AProofOwed> $owed */
    private function __construct(private array $owed) {}

    /** These proofs, in the stack's order; reindexed for a named spread's keys. */
    public static function of(AProofOwed ...$owed): self
    {
        return new self(array_values($owed));
    }

    /** @return Traversable<int, AProofOwed> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->owed);
    }

    public function count(): int
    {
        return count($this->owed);
    }
}
