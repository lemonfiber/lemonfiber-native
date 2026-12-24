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
 * Every credential, another service's or the operator's own, an install or update would hand a third-party plugin, in the stack's order.
 *
 * None at all is an answer: a first-party plugin, or one that asks for no
 * credential of either, is handed none.
 *
 * @implements IteratorAggregate<int, AGrantAsked>
 */
final readonly class TheGrantsAsked implements Countable, IteratorAggregate
{
    /** @param list<AGrantAsked> $asked */
    private function __construct(private array $asked) {}

    /** These grants, in the stack's order; reindexed for a named spread's keys. */
    public static function these(AGrantAsked ...$asked): self
    {
        return new self(array_values($asked));
    }

    /** Every line their approvals are given by, as the stack spells each; none for a grant whose owner or standing this app has no word for. */
    public function approvals(): PluginLines
    {
        $approvals = [];

        foreach ($this->asked as $asked) {
            if ($asked->grant()->isOffered()) {
                $approvals[] = $asked->approval();
            }
        }

        return PluginLines::under('approval', ...$approvals);
    }

    /** Every line their approvals are given or declined by, as the stack spells each, whether or not this app has a word for the grant's owner and standing. */
    public function everyApproval(): PluginLines
    {
        $approvals = [];

        foreach ($this->asked as $asked) {
            $approvals[] = $asked->approval();
        }

        return PluginLines::under('approval', ...$approvals);
    }

    /** Whether any of these carries the operator's own credential, rather than a service's. */
    public function includeTheOperatorsOwn(): bool
    {
        return array_any($this->asked, static fn(AGrantAsked $asked): bool => $asked->grant()->whose() === WhoseCredentialItIs::TheOperators);
    }

    /** @return Traversable<int, AGrantAsked> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->asked);
    }

    public function count(): int
    {
        return count($this->asked);
    }
}
