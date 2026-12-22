<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;

use function count;

use Countable;
use IteratorAggregate;
use Traversable;

use function trim;

/**
 * Each curator, by its name, whose library could not be read, so an item could not be traced through it.
 *
 * An item none of the others holds may still be one of these, so a trace
 * naming any of them cannot say nobody asked for it.
 *
 * @implements IteratorAggregate<int, string>
 */
final readonly class TheCuratorsNotRead implements Countable, IteratorAggregate
{
    /** @param list<string> $curators */
    private function __construct(private array $curators) {}

    /** In the stack's order; a blank name is refused. */
    public static function named(string ...$curators): self
    {
        foreach ($curators as $curator) {
            if (trim($curator) === '') {
                throw TheTraceSaysNothing::about('untraced');
            }
        }

        return new self(array_values($curators));
    }

    /** Every curator could be read. */
    public static function none(): self
    {
        return new self([]);
    }

    /** @return Traversable<int, string> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->curators);
    }

    public function count(): int
    {
        return count($this->curators);
    }
}
