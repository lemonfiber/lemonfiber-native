<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * One local item a cross-seed pass matched, as the torrent client names it, with each match.
 */
final readonly class AMatchedItem
{
    private function __construct(private string $item, private TheCrossSeedMatches $matches) {}

    public static function of(string $item, ACrossSeedMatch ...$matches): self
    {
        return new self($item, TheCrossSeedMatches::these(...$matches));
    }

    public function item(): string
    {
        return $this->item;
    }

    public function matches(): TheCrossSeedMatches
    {
        return $this->matches;
    }
}
