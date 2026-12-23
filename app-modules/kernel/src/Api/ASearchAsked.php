<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/**
 * What asking a cross-seed pass came to, as the stack answered it: started, already running, not started and why, or nothing asked.
 */
final readonly class ASearchAsked
{
    private function __construct(private ?HowASearchWasTaken $taken, private string $why) {}

    public static function started(): self
    {
        return new self(HowASearchWasTaken::Started, '');
    }

    /** A pass was already running, so none started. */
    public static function busy(): self
    {
        return new self(HowASearchWasTaken::Busy, '');
    }

    /** The tool did not start one, for the reason it gave. */
    public static function unanswered(string $why): self
    {
        return new self(HowASearchWasTaken::Unanswered, trim($why));
    }

    /** No pass was asked for with this answer. */
    public static function something(): self
    {
        return new self(HowASearchWasTaken::Something, '');
    }

    public static function notAsked(): self
    {
        return new self(null, '');
    }

    /**
     * Say what happens where a pass was asked for and where none was.
     *
     * @template TAsked of object
     * @template TNotAsked of object
     *
     * @param  Closure(HowASearchWasTaken, string): TAsked $asked    how it was taken, and why the tool did not start one, empty where it did
     * @param  Closure(): TNotAsked                        $notAsked
     * @return TAsked|TNotAsked
     */
    public function either(Closure $asked, Closure $notAsked): object
    {
        return $this->taken instanceof HowASearchWasTaken ? $asked($this->taken, $this->why) : $notAsked();
    }
}
