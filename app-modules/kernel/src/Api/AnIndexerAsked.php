<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * One indexer a cross-seed pass asked, and whether it failed during the pass.
 */
final readonly class AnIndexerAsked
{
    private function __construct(private string $name, private bool $failed, private string $why) {}

    /** It answered every search the pass asked of it. */
    public static function answered(string $name): self
    {
        return new self($name, failed: false, why: '');
    }

    /** It failed during the pass, which went on with the others, for the reason the tool gave. */
    public static function failed(string $name, string $why): self
    {
        return new self($name, failed: true, why: trim($why));
    }

    public function name(): string
    {
        return $this->name;
    }

    public function failedThePass(): bool
    {
        return $this->failed;
    }

    /** Why it failed; empty where it answered. */
    public function why(): string
    {
        return $this->why;
    }
}
