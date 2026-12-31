<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * Every download still coming down inside what a stop would stop, in the stack's order.
 *
 * @implements IteratorAggregate<int, ADownloadItWouldInterrupt>
 */
final readonly class TheDownloadsComingDown implements IteratorAggregate
{
    /** @param list<ADownloadItWouldInterrupt> $downloads */
    private function __construct(private array $downloads, private TheClientsThatDidNotSay $unsaid) {}

    /** These, in the stack's order. */
    public static function these(ADownloadItWouldInterrupt ...$downloads): self
    {
        return new self(array_values($downloads), TheClientsThatDidNotSay::of());
    }

    /** The same, beside the clients that did not say what they are downloading. */
    public function beside(TheClientsThatDidNotSay $unsaid): self
    {
        return new self($this->downloads, $unsaid);
    }

    /** The clients that did not say, of which it cannot be told whether anything is downloading there. */
    public function unsaid(): TheClientsThatDidNotSay
    {
        return $this->unsaid;
    }

    /** @return Traversable<int, ADownloadItWouldInterrupt> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->downloads);
    }

}
