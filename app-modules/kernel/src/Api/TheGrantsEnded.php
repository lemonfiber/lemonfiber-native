<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_any;
use function array_values;

use ArrayIterator;

use function count;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Every grant an act ended or would end, in the stack's order; none at all is an answer.
 *
 * @implements IteratorAggregate<int, AGrantEnded>
 */
final readonly class TheGrantsEnded implements Countable, IteratorAggregate
{
    /** @param list<AGrantEnded> $ended */
    private function __construct(private array $ended) {}

    public static function these(AGrantEnded ...$ended): self
    {
        return new self(array_values($ended));
    }

    /** Whether any of these carries the operator's own credential, rather than a service's. */
    public function includeTheOperatorsOwn(): bool
    {
        return array_any($this->ended, static fn(AGrantEnded $end): bool => $end->grant()->whose() === WhoseCredentialItIs::TheOperators);
    }

    /** @return Traversable<int, AGrantEnded> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->ended);
    }

    public function count(): int
    {
        return count($this->ended);
    }
}
