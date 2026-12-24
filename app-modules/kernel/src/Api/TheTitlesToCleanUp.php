<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each title a cleanup plan holds candidates of, whole, in the order the stack gave them.
 *
 * @implements IteratorAggregate<int, ATitleToCleanUp>
 */
final readonly class TheTitlesToCleanUp implements IteratorAggregate
{
    /** @param list<ATitleToCleanUp> $held */
    private function __construct(private array $held) {}

    public static function these(ATitleToCleanUp ...$held): self
    {
        return new self(array_values($held));
    }

    /** Whether removing the files of every title may be agreed to: not where one's kind is a word this app has no word for. */
    public function isOffered(): bool
    {
        foreach ($this->held as $title) {
            if (! $title->isOffered()) {
                return false;
            }
        }

        return true;
    }

    /** @return Traversable<int, ATitleToCleanUp> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->held);
    }
}
