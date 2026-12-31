<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * What choosing a format for music did: the format, what became of the choice, and what the music service made of it.
 *
 * Its own answer rather than a {@see TheQualityChosen}, because music is
 * carried straight to its service where a preset is only recorded: the stack
 * answers a music choice with what asking the service came to.
 */
final readonly class AFormatChoiceMade
{
    private function __construct(
        private AFormatInForce $format,
        private WhatBecameOfTheChoice $became,
        private WhatBecameOfAskingIt $applied,
        private string $changes,
        private AnOffer $offer,
        private WhatMusicIsSetTo $replaces,
    ) {}

    /** What the stack reported, with what the choice changes in its words; a blank sentence is refused. */
    public static function reported(AFormatInForce $format, WhatBecameOfTheChoice $became, WhatBecameOfAskingIt $applied, string $changes): self
    {
        if (trim($changes) === '') {
            throw QualitySaysNothing::about('changes');
        }

        return new self($format, $became, $applied, $changes, AnOffer::none(), WhatMusicIsSetTo::unset());
    }

    /** The same answer, reviewing the choice under this name, beside the format on record. */
    public function reviewing(WhatMusicIsSetTo $replaces, AnOffer $offer): self
    {
        return new self($this->format, $this->became, $this->applied, $this->changes, $offer, $replaces);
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

    /** The format on record that this one takes the place of, or none where none was chosen. */
    public function replaces(): WhatMusicIsSetTo
    {
        return $this->replaces;
    }

    /** What the choice changes, in the stack's words. */
    public function changes(): string
    {
        return $this->changes;
    }

    /** The format chosen, with what it means and costs. */
    public function format(): AFormatInForce
    {
        return $this->format;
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

    /** What became of applying it to the music service. */
    public function applied(): WhatBecameOfAskingIt
    {
        return $this->applied;
    }
}
