<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each panel of a dashboard that draws nothing from the store, by its title, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, string>
 */
final readonly class ThePanelsDrawingNothing implements IteratorAggregate
{
    /** @param list<string> $titled */
    private function __construct(private array $titled) {}

    public static function of(string ...$titled): self
    {
        return new self(array_values($titled));
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->titled);
    }
}
