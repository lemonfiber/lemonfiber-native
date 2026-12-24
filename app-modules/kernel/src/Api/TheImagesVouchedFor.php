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
 * Every image a plugin pins and what vouched for each, in the stack's order.
 *
 * None is an answer: a record written before images were kept carries none.
 *
 * @implements IteratorAggregate<int, AnImageVouchedFor>
 */
final readonly class TheImagesVouchedFor implements Countable, IteratorAggregate
{
    /** @param list<AnImageVouchedFor> $images */
    private function __construct(private array $images) {}

    /** These images, in the stack's order; reindexed for a named spread's keys. */
    public static function of(AnImageVouchedFor ...$images): self
    {
        return new self(array_values($images));
    }

    /** @return Traversable<int, AnImageVouchedFor> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->images);
    }

    public function count(): int
    {
        return count($this->images);
    }

    /** Whether a yes may be given beside them: how each is vouched for is a word this app has. */
    public function areOffered(): bool
    {
        return array_all($this->images, static fn(AnImageVouchedFor $image): bool => $image->isOffered());
    }
}
