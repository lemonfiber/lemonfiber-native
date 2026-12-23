<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * Whether a running copy is writing, slowed to the operator's limit, or stalled, as the stack read it.
 */
final readonly class HowTheCopyMoves
{
    private function __construct(private ?int $limit, private ?Instant $wrote, private bool $unsaid = false) {}

    /** It is writing as fast as it can. */
    public static function working(): self
    {
        return new self(null, null);
    }

    /** It is held to the operator's limit, in bytes a second. */
    public static function paced(int $limit): self
    {
        return new self($limit, null);
    }

    /** It has written nothing since then, for longer than the operator's minutes. */
    public static function stalled(Instant $wrote): self
    {
        return new self(null, $wrote);
    }

    /** It moves in a way the stack names in a word this app has no word for. */
    public static function unsaid(): self
    {
        return new self(null, null, unsaid: true);
    }

    /**
     * Say what happens in each case, and get back what you built.
     *
     * @template R of object
     *
     * @param Closure(): R         $working
     * @param Closure(int): R      $paced
     * @param Closure(Instant): R  $stalled
     * @param Closure(): R         $something
     *
     * @return R
     */
    public function either(Closure $working, Closure $paced, Closure $stalled, Closure $something): object
    {
        return match (true) {
            $this->unsaid => $something(),
            $this->wrote instanceof Instant => $stalled($this->wrote),
            $this->limit !== null => $paced($this->limit),
            default => $working(),
        };
    }
}
