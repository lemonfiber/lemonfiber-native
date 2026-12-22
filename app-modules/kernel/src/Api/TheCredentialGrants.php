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
 * Every grant of a credential to a third-party plugin, in the stack's order.
 *
 * None at all is an answer: a stack whose plugins are first-party grants none.
 *
 * @implements IteratorAggregate<int, ACredentialGrant>
 */
final readonly class TheCredentialGrants implements Countable, IteratorAggregate
{
    /** @param list<ACredentialGrant> $grants */
    private function __construct(private array $grants) {}

    /** These grants, in the stack's order; reindexed for a named spread's keys. */
    public static function of(ACredentialGrant ...$grants): self
    {
        return new self(array_values($grants));
    }

    /** Those of these to that plugin, in this order. */
    public function toPlugin(APluginId $plugin): self
    {
        return new self(array_values(array_filter($this->grants, static fn(ACredentialGrant $grant): bool => $grant->plugin()->named() === $plugin->named())));
    }

    /** Those of these standing as that says, in this order. */
    public function standing(WhetherAGrantCrosses $state): self
    {
        return new self(array_values(array_filter($this->grants, static fn(ACredentialGrant $grant): bool => $grant->state() === $state)));
    }

    /** Whether any of these carries the operator's own credential, rather than a service's. */
    public function includeTheOperatorsOwn(): bool
    {
        return array_any($this->grants, static fn(ACredentialGrant $grant): bool => $grant->whose() === WhoseCredentialItIs::TheOperators);
    }

    /** @return Traversable<int, ACredentialGrant> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->grants);
    }

    public function count(): int
    {
        return count($this->grants);
    }
}
