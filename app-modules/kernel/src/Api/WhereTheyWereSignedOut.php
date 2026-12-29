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
 * Each place a reset signs somebody out of, with how that went there.
 *
 * @implements IteratorAggregate<int, ASignOut>
 */
final readonly class WhereTheyWereSignedOut implements Countable, IteratorAggregate
{
    /** @param list<ASignOut> $places */
    private function __construct(private array $places) {}

    /** These, in the stack's order. */
    public static function of(ASignOut ...$places): self
    {
        return new self(array_values($places));
    }

    /** Whether the stack says they are signed out at every place it named, and it named one. */
    public function isEverywhere(): bool
    {
        foreach ($this->places as $place) {
            if ($place->went() !== HowASignOutWent::SignedOut) {
                return false;
            }
        }

        return $this->places !== [];
    }

    /** @return Traversable<int, ASignOut> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->places);
    }

    public function count(): int
    {
        return count($this->places);
    }
}
