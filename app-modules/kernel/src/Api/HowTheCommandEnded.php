<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/** How the command a verb ran ended: it succeeded, or it failed with the last lines it wrote. */
final readonly class HowTheCommandEnded
{
    private function __construct(private bool $failed, private string $wrote) {}

    public static function succeeded(): self
    {
        return new self(failed: false, wrote: '');
    }

    /** It did not succeed, with the last lines it wrote, or nothing where the stack gave none. */
    public static function failed(string $wrote): self
    {
        return new self(failed: true, wrote: trim($wrote));
    }

    public function hasFailed(): bool
    {
        return $this->failed;
    }

    /** The last lines it wrote before it failed, or nothing. */
    public function wrote(): string
    {
        return $this->wrote;
    }
}
