<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/**
 * Where one item got to: the answer to *where is my show?*.
 *
 * Nothing asked for is an answer of its own — no monitored item matched what
 * was followed — and is told apart from an item that was followed and got
 * nowhere. Where a curator's library could not be read and none of the others
 * holds the item, whether anybody asked for it is not known, and that is a
 * third answer. A trace carries how sure it is of the item it followed, since
 * a guess drawn as fact is worse than a marked one.
 */
final readonly class WhereItGotTo
{
    private function __construct(
        private string $item,
        private ?WhatTheTraceFound $found,
        private TheCuratorsNotRead $untraced,
        private string $stall,
    ) {}

    /** No monitored item matched what was followed, and every curator could be read: nobody asked for it. */
    public static function nothingAskedFor(string $item): self
    {
        return new self(self::named($item), null, TheCuratorsNotRead::none(), '');
    }

    /**
     * No curator that could be read holds a monitored item for it, and these could not be read: whether anybody asked for it is not known.
     *
     * Why it stopped is the stack's sentence, blank where it gave none; no curator named is refused.
     */
    public static function notKnown(string $item, TheCuratorsNotRead $untraced, string $stall): self
    {
        if ($untraced->count() === 0) {
            throw TheTraceSaysNothing::about('untraced');
        }

        return new self(self::named($item), null, $untraced, trim($stall));
    }

    /** An item was followed, and this is what was found. */
    public static function followed(string $item, WhatTheTraceFound $found): self
    {
        return new self(self::named($item), $found, TheCuratorsNotRead::none(), '');
    }

    /** The same answer, with these curators whose libraries could not be read. */
    public function notTracedThrough(TheCuratorsNotRead $untraced): self
    {
        return new self($this->item, $this->found, $untraced, $this->stall);
    }

    /** Each curator it could not be traced through, none where every one could be read. */
    public function untraced(): TheCuratorsNotRead
    {
        return $this->untraced;
    }

    /** What was followed, as it was asked for. */
    public function item(): string
    {
        return $this->item;
    }

    /**
     * Say what happens in each case, and get back what you built.
     *
     * @template TNothing of object
     * @template TFollowed of object
     * @template TNotKnown of object
     *
     * @param Closure(): TNothing $nothingAskedFor
     * @param Closure(WhatTheTraceFound): TFollowed $followed
     * @param Closure(string): TNotKnown $notKnown given why it stopped, in the stack's words, or blank
     *
     * @return TNothing|TFollowed|TNotKnown
     */
    public function either(Closure $nothingAskedFor, Closure $followed, Closure $notKnown): object
    {
        $found = $this->found;

        if ($found instanceof WhatTheTraceFound) {
            return $followed($found);
        }

        return $this->untraced->count() === 0 ? $nothingAskedFor() : $notKnown($this->stall);
    }

    private static function named(string $item): string
    {
        if (trim($item) === '') {
            throw TheTraceSaysNothing::about('item');
        }

        return $item;
    }
}
