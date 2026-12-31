<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Closure;

use function trim;

/**
 * The quality in force on one stack, and what the stack did with the choice it was last asked about.
 *
 * The same answer whether the stack was only read or asked to choose: a
 * choice comes back as the whole of what is in force, with what became of it.
 */
final readonly class TheQualityChosen
{
    private function __construct(
        private ThePresetsInForce $presets,
        private WhatMusicIsSetTo $music,
        private WhatBecameOfTheChoice $became,
        private bool $customised,
        private WhatAChoiceMayBeMadeFrom $offered,
        private string $changes,
        private TheQualitySyncs $syncs,
        private bool $rehearsed,
        private AnOffer $offer,
        private ?APresetInForce $proposed,
    ) {}

    /**
     * What the stack reported.
     *
     * `$changes` is what the choice changes, in the stack's words, where the
     * answer is to one, and empty where it is a reading of what is in force.
     */
    public static function reported(
        ThePresetsInForce $presets,
        WhatMusicIsSetTo $music,
        WhatBecameOfTheChoice $became,
        bool $customised,
        WhatAChoiceMayBeMadeFrom $offered,
        string $changes,
    ): self {
        return new self($presets, $music, $became, $customised, $offered, trim($changes), TheQualitySyncs::these(), rehearsed: false, offer: AnOffer::none(), proposed: null);
    }

    /** What a choice may be made from, in the stack's words. */
    public function offered(): WhatAChoiceMayBeMadeFrom
    {
        return $this->offered;
    }

    /** What the choice changes, in the stack's words, or empty where the answer is to no choice. */
    public function changes(): string
    {
        return $this->changes;
    }

    /** The presets in force, the overall choice first. */
    public function presets(): ThePresetsInForce
    {
        return $this->presets;
    }

    /** The format chosen for music, or none. */
    public function music(): WhatMusicIsSetTo
    {
        return $this->music;
    }

    /** What became of the choice. */
    public function became(): WhatBecameOfTheChoice
    {
        return $this->became;
    }

    /** Whether the yes this decides may be offered: not where the stack names what became of the choice in a word this app has no word for. */
    public function isOffered(): bool
    {
        return TheActItDecides::isOffered($this->became);
    }

    /**
     * Whether the quality configuration was edited by hand since the stack wrote it.
     *
     * Where it was, the preset is no longer in charge of it, and the stack
     * leaves the edit as it stands.
     */
    public function customised(): bool
    {
        return $this->customised;
    }

    /** The same answer, with each curator's quality sync and whether it was a rehearsal. */
    public function syncing(TheQualitySyncs $syncs, bool $rehearsed): self
    {
        return new self($this->presets, $this->music, $this->became, $this->customised, $this->offered, $this->changes, $syncs, $rehearsed, $this->offer, $this->proposed);
    }

    /** The same answer, reviewing this choice under the name the stack gave the review; what is in force stays what is on record. */
    public function proposing(APresetInForce $proposed, AnOffer $offer): self
    {
        return new self($this->presets, $this->music, $this->became, $this->customised, $this->offered, $this->changes, $this->syncs, $this->rehearsed, $offer, $proposed);
    }

    /** Whether a yes can follow it: a pending choice whose review the stack named. */
    public function takesAYes(): bool
    {
        return $this->became === WhatBecameOfTheChoice::Pending && $this->offer->wasNamed();
    }

    /** The name a yes to this review carries back, or none where the stack gave none. */
    public function offer(): AnOffer
    {
        return $this->offer;
    }

    /**
     * The choice asked for, where the stack reviewed one and has not recorded it.
     *
     * @template TProposed of object
     * @template TNothing of object
     *
     * @param Closure(APresetInForce): TProposed $proposed
     * @param Closure(): TNothing                $nothing
     *
     * @return TProposed|TNothing
     */
    public function proposal(Closure $proposed, Closure $nothing): object
    {
        return $this->proposed instanceof APresetInForce ? $proposed($this->proposed) : $nothing();
    }

    public function syncs(): TheQualitySyncs
    {
        return $this->syncs;
    }

    /** Whether the stack answered a rehearsal, writing nothing. */
    public function wasRehearsed(): bool
    {
        return $this->rehearsed;
    }
}
