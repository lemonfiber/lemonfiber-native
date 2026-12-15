<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

/**
 * An announce line to replay through the filters, as the channel delivered it, with the tracker it was announced on and the one filter it is held against, or every filter.
 */
final readonly class ALineToReplay
{
    private function __construct(private string $line, private string $tracker, private string $filter) {}

    /** Against every filter. */
    public static function throughEvery(string $line, string $tracker): self
    {
        return new self($line, $tracker, '');
    }

    /** Against one filter. */
    public static function through(string $line, string $tracker, string $filter): self
    {
        return new self($line, $tracker, $filter);
    }

    /** The line, as typed, for the stack to judge. */
    public function line(): string
    {
        return $this->line;
    }

    public function tracker(): string
    {
        return $this->tracker;
    }

    /**
     * Say what happens for a line held against every filter and for one held against one.
     *
     * @template TEvery of object
     * @template TOne of object
     *
     * @param  Closure(): TEvery     $throughEvery
     * @param  Closure(string): TOne $through      the one filter
     * @return TEvery|TOne
     */
    public function either(Closure $throughEvery, Closure $through): object
    {
        return $this->filter === '' ? $throughEvery() : $through($this->filter);
    }
}
