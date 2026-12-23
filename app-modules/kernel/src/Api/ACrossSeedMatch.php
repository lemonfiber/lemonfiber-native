<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function array_values;

use Closure;

/**
 * One match a cross-seed pass decided, on the tracker it is on, with what the decision names.
 */
final readonly class ACrossSeedMatch
{
    /** @param list<string> $missing */
    private function __construct(
        private string $tracker,
        private WhatAMatchCameTo $came,
        private string $link = '',
        private HowALinkFormed $formed = HowALinkFormed::Hardlink,
        private string $said = '',
        private array $missing = [],
        private string $source = '',
    ) {}

    /** Added, seeding from the files on disk through the link it formed. */
    public static function added(string $tracker, string $link, HowALinkFormed $formed): self
    {
        return new self($tracker, WhatAMatchCameTo::Added, link: $link, formed: $formed);
    }

    /** What a pass that adds would add; a dry run added nothing. */
    public static function wouldAdd(string $tracker): self
    {
        return new self($tracker, WhatAMatchCameTo::WouldAdd);
    }

    /** Not a match: the layout differs, as `$difference` says. */
    public static function nearMiss(string $tracker, string $difference): self
    {
        return new self($tracker, WhatAMatchCameTo::NearMiss, said: $difference);
    }

    /** Not a match: only part of the data matches, these pieces missing. */
    public static function partial(string $tracker, string ...$missing): self
    {
        return new self($tracker, WhatAMatchCameTo::Partial, missing: array_values($missing));
    }

    /** Passed over, for the reason given. */
    public static function skipped(string $tracker, string $why): self
    {
        return new self($tracker, WhatAMatchCameTo::Skipped, said: $why);
    }

    /** Refused: the source and the link would not sit on one filesystem. */
    public static function refused(string $tracker, string $source, string $link): self
    {
        return new self($tracker, WhatAMatchCameTo::Refused, link: $link, source: $source);
    }

    /** A decision the stack names in a word this app has no word for. */
    public static function something(string $tracker): self
    {
        return new self($tracker, WhatAMatchCameTo::Something);
    }

    /** The tracker the match is on, as the stack names it. */
    public function tracker(): string
    {
        return $this->tracker;
    }

    public function cameTo(): WhatAMatchCameTo
    {
        return $this->came;
    }

    /**
     * Say what happens for each decision, and get back what you built.
     *
     * @template TAdded of object
     * @template TWouldAdd of object
     * @template TNearMiss of object
     * @template TPartial of object
     * @template TSkipped of object
     * @template TRefused of object
     * @template TSomething of object
     *
     * @param  Closure(string, HowALinkFormed): TAdded $added      the link and how it formed
     * @param  Closure(): TWouldAdd                    $wouldAdd
     * @param  Closure(string): TNearMiss              $nearMiss   how the layout differs
     * @param  Closure(string ...): TPartial           $partial    each piece missing
     * @param  Closure(string): TSkipped               $skipped    why
     * @param  Closure(string, string): TRefused       $refused    the source and the link
     * @param  Closure(): TSomething                   $something  a decision this app has no word for
     * @return TAdded|TWouldAdd|TNearMiss|TPartial|TSkipped|TRefused|TSomething
     */
    public function either(Closure $added, Closure $wouldAdd, Closure $nearMiss, Closure $partial, Closure $skipped, Closure $refused, Closure $something): object
    {
        return match ($this->came) {
            WhatAMatchCameTo::Added => $added($this->link, $this->formed),
            WhatAMatchCameTo::WouldAdd => $wouldAdd(),
            WhatAMatchCameTo::NearMiss => $nearMiss($this->said),
            WhatAMatchCameTo::Partial => $partial(...$this->missing),
            WhatAMatchCameTo::Skipped => $skipped($this->said),
            WhatAMatchCameTo::Refused => $refused($this->source, $this->link),
            WhatAMatchCameTo::Something => $something(),
        };
    }
}
