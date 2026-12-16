<?php

declare(strict_types=1);

namespace Modules\Household\Internal\Screens;

use Modules\Household\Internal\ViewModels\TheLanguagesToFlagIn;
use Modules\Household\Internal\ViewModels\WhatFlaggingASubtitleShows;
use Modules\Household\Internal\ViewModels\WhatThisTitleTurnedOutToBe;
use Modules\Kernel\Api\HoldingId;
use Modules\Kernel\Api\SayingASubtitleIsWrong;
use Modules\Kernel\Api\WhetherItIsOffered;
use Native\Mobile\Edge\NativeComponent;

/**
 * Saying the subtitle on a film or an episode is wrong, from the title's page, in one of the household's subtitle languages.
 *
 * Offered only where the house offers `subtitle-flag` to the member and names
 * a language to flag in, and only for a film or an episode the page shows.
 *
 * **It reads the screen's own `$around`**, which answers what the house
 * offers, and its own `$subtitles`, which asks the house. That is the
 * coupling, stated here because a trait cannot declare it.
 *
 * @phpstan-require-extends NativeComponent
 */
trait FlagsWrongSubtitles
{
    /** The languages to flag in, as last read, so a frame asks the house once; public so the screen's state holds it. */
    public ?TheLanguagesToFlagIn $flaggableIn = null;

    /** The film or episode whose subtitle is being flagged, by the id the shelf lists it under, or empty; public for the same reason. */
    public string $flagging = '';

    /** What the film or episode being flagged is called; public for the same reason. */
    public string $flaggingTitled = '';

    /** What the last flag came to, once it was sent; public for the same reason. */
    public ?WhatFlaggingASubtitleShows $flagged = null;

    /** The title the page shows, asked once per frame. */
    abstract public function title(): WhatThisTitleTurnedOutToBe;

    /** The languages a subtitle may be flagged in here: none where the house does not offer flagging or names no language. */
    public function subtitlesToFlag(): TheLanguagesToFlagIn
    {
        return $this->flaggableIn ??= $this->around->offers($this->stack(), SayingASubtitleIsWrong::FlagIt) === WhetherItIsOffered::Offered
            ? $this->subtitles->languagesOn($this->stack())
            : TheLanguagesToFlagIn::none();
    }

    /** Open the languages over the page for the film or episode `$id` names, where the page shows one and there is a language to flag in. */
    public function flagTheSubtitlesOf(string $id): void
    {
        $titled = $this->title()->title?->flaggable($id);

        if ($titled === null || $this->subtitlesToFlag()->each === []) {
            return;
        }

        $this->flagging = $id;
        $this->flaggingTitled = $titled;
        $this->flagged = null;
    }

    /** Close the languages without flagging anything more. */
    public function keepTheSubtitles(): void
    {
        $this->flagging = '';
        $this->flaggingTitled = '';
        $this->flagged = null;
    }

    /** Flag the subtitle in the language `$word` names, where one is being flagged and it is a language the house offers. */
    public function flagIn(string $word): void
    {
        $language = $this->subtitlesToFlag()->named($word);

        if ($this->flagging === '' || $language === null) {
            return;
        }

        $this->flagged = $this->subtitles->flag($this->stack(), HoldingId::called($this->flagging), $language);
    }
}
