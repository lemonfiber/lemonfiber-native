<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AFormatChoiceMade;
use Modules\Kernel\Api\AFormatInForce;
use Modules\Kernel\Api\APresetInForce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheQualityChosen;
use Modules\Kernel\Api\WhatBecameOfTheChoice;
use Modules\Kernel\Api\WordsToChooseFrom;
use Modules\Operator\Internal\ViewModels\AFormatAsShown;
use Modules\Operator\Internal\ViewModels\AFormatChoiceAsShown;
use Modules\Operator\Internal\ViewModels\APresetAsShown;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;
use Modules\Operator\Internal\ViewModels\TheQualityTurnedOutToBe;

/**
 * What asking a stack about quality produces, as the fields a screen draws.
 *
 * `F2`: data in, view model out. Every word is handed on as the stack wrote
 * it; nothing here names a preset or works out a size.
 *
 * **What was asked for is apart from what is in force.** A reviewed choice is
 * carried as the proposal, with what playing it costs here, and the presets in
 * force stay the ones on record until the stack says otherwise.
 */
final readonly class HowTheQualityReads
{
    /** This device no longer holds a session for that stack. */
    public function signedOut(): TheQualityTurnedOutToBe
    {
        return $this->nothingFrom(HowTheReadingWent::theSessionEnded());
    }

    /** The stack answered, and this is what is in force. */
    public function this(TheQualityChosen $chosen): TheQualityTurnedOutToBe
    {
        $presets = [];

        foreach ($chosen->presets() as $preset) {
            $presets[] = $this->preset($preset);
        }

        $shown = new TheQualityTurnedOutToBe(
            went: HowTheReadingWent::itCameBack(),
            presets: $presets,
            music: $chosen->music()->either(set: $this->format(...), unset: AFormatAsShown::none(...)),
            becameSaid: $chosen->became()->saidOnTheScreen(),
            customised: $chosen->customised(),
            offeredPresets: $this->words($chosen->offered()->presets()),
            offeredFormats: $this->words($chosen->offered()->formats()),
            offeredKinds: $this->words($chosen->offered()->kinds()),
            changes: $chosen->changes(),
            notOffered: $this->notOffered($chosen),
        );

        return $chosen->proposal(
            proposed: fn(APresetInForce $asked): TheQualityTurnedOutToBe => $shown->proposing($this->preset($asked)),
            nothing: static fn(): TheQualityTurnedOutToBe => $shown,
        );
    }

    /** It did not, and this is what the operator met. */
    public function met(Obstacle $why): TheQualityTurnedOutToBe
    {
        return $this->nothingFrom(HowTheReadingWent::somethingStopped($why));
    }

    /** What choosing a format for music did. */
    public function music(AFormatChoiceMade $made): AFormatChoiceAsShown
    {
        return new AFormatChoiceAsShown(
            format: $this->format($made->format()),
            becameSaid: $made->became()->saidOnTheScreen(),
            appliedSaid: $made->applied()->saidOnTheScreen(),
            detail: $made->applied()->detail(),
            changes: $made->changes(),
            notOffered: $this->notOffered($made),
            replaces: $made->replaces()->either(set: $this->format(...), unset: AFormatAsShown::none(...))->format,
        );
    }

    /** What a choice came to where a yes was given: the review anew where what was agreed to had moved. */
    public function afterAYes(TheQualityChosen $chosen): TheQualityTurnedOutToBe
    {
        $shown = $this->this($chosen);

        return $chosen->became() === WhatBecameOfTheChoice::Pending ? $shown->readAnew() : $shown;
    }

    /** What choosing a format came to where a yes was given, for {@see self::afterAYes()}'s reason. */
    public function musicAfterAYes(AFormatChoiceMade $made): AFormatChoiceAsShown
    {
        $shown = $this->music($made);

        return $made->became() === WhatBecameOfTheChoice::Pending ? $shown->readAnew() : $shown;
    }

    /** Why no yes is offered: a word this app does not know, or a pending review the stack gave no name. */
    private function notOffered(TheQualityChosen|AFormatChoiceMade $answered): string
    {
        return $answered->isOffered() && $answered->became() !== WhatBecameOfTheChoice::Pending
            ? ''
            : new WhyNoYesIsOffered()->of($answered->isOffered(), $answered->offer());
    }

    /** One preset in force, as the row that draws it. */
    private function preset(APresetInForce $preset): APresetAsShown
    {
        return new APresetAsShown(
            scope: $preset->scope(),
            preset: $preset->preset(),
            means: $preset->means(),
            resolution: $preset->resolution(),
            sizePerHour: $preset->sizePerHour(),
            transcoding: $preset->transcoding(),
            transcodesHere: $preset->transcodesHere(),
        );
    }

    /** The format chosen for music, as the rows that draw it. */
    private function format(AFormatInForce $format): AFormatAsShown
    {
        return new AFormatAsShown(
            scope: $format->scope(),
            format: $format->format(),
            means: $format->means(),
            targets: $format->targets(),
            sizePerHour: $format->sizePerHour(),
            note: $format->note(),
        );
    }

    /**
     * One list of words a choice may be made from, as the rows a template joins.
     *
     * @return list<string>
     */
    private function words(WordsToChooseFrom $offered): array
    {
        $words = [];

        foreach ($offered as $word) {
            $words[] = $word;
        }

        return $words;
    }

    /** An answer with nothing in it, for a reading that did not come back. */
    private function nothingFrom(HowTheReadingWent $went): TheQualityTurnedOutToBe
    {
        return new TheQualityTurnedOutToBe(
            went: $went,
            presets: [],
            music: AFormatAsShown::none(),
            becameSaid: '',
            customised: false,
            offeredPresets: [],
            offeredFormats: [],
            offeredKinds: [],
            changes: '',
        );
    }
}
