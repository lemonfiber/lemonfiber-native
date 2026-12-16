<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Each day of playback kept, oldest first.
 *
 * @implements IteratorAggregate<int, ADayOfPlayback>
 */
final readonly class TheDaysOfPlayback implements IteratorAggregate
{
    /** @param list<ADayOfPlayback> $days */
    private function __construct(private array $days) {}

    public static function these(ADayOfPlayback ...$days): self
    {
        return new self(array_values($days));
    }

    /** @return Traversable<int, ADayOfPlayback> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->days);
    }
}
