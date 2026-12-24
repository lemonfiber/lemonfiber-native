<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_all;
use function array_values;

use ArrayIterator;

use function count;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Every recipe a plugin declares, in the manifest's order.
 *
 * @implements IteratorAggregate<int, ARecipe>
 */
final readonly class TheRecipes implements Countable, IteratorAggregate
{
    /** @param list<ARecipe> $recipes */
    private function __construct(private array $recipes) {}

    /** These, in the stack's order. */
    public static function these(ARecipe ...$recipes): self
    {
        return new self(array_values($recipes));
    }

    /** @return Traversable<int, ARecipe> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->recipes);
    }

    public function count(): int
    {
        return count($this->recipes);
    }

    /** Whether a yes may be given beside them: when each runs is a word this app has. */
    public function areOffered(): bool
    {
        return array_all($this->recipes, static fn(ARecipe $recipe): bool => $recipe->isOffered());
    }
}
