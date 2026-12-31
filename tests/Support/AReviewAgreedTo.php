<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\APresetInForce;
use Modules\Kernel\Api\APresetToChoose;
use Modules\Kernel\Api\AReviewedChoice;
use Modules\Kernel\Api\ASettingAgreed;
use Modules\Kernel\Api\Cost;
use Modules\Kernel\Api\ProposedChange;
use Modules\Kernel\Api\Stance;
use Modules\Kernel\Api\ThePresetsInForce;
use Modules\Kernel\Api\TheQualityChosen;
use Modules\Kernel\Api\WhatAChangeComesTo;
use Modules\Kernel\Api\WhatAChoiceMayBeMadeFrom;
use Modules\Kernel\Api\WhatBecameOfTheChoice;
use Modules\Kernel\Api\WhatItHoldsNow;
use Modules\Kernel\Api\WhatMusicIsSetTo;
use Modules\Kernel\Api\WhatToSet;
use Modules\Kernel\Api\WhereTheChangeStands;
use Modules\Kernel\Api\WordsToChooseFrom;

/** A yes to the review of a setting or of a quality choice, for a test that sends one. */
final readonly class AReviewAgreedTo
{
    /** The name every review here carries, which the yes sends back. */
    public const string OFFER = 'what-was-read';

    /** The yes to setting this to this, against a review of it. */
    public static function setting(string $key, string $value): ASettingAgreed
    {
        return ASettingAgreed::having(WhatToSet::to($key, $value), self::review($key, $value));
    }

    /** The stack's review of it, staged and named. */
    public static function review(string $key, string $value, string $offer = self::OFFER): WhereTheChangeStands
    {
        return WhereTheChangeStands::at(ProposedChange::of($key, $value, WhatItHoldsNow::nothingYet(), Cost::Cheap), Stance::Pending, WhatAChangeComesTo::nothing())
            ->offering(AnOffer::named($offer));
    }

    /** The yes to choosing this preset for this kind, against a review of it. */
    public static function preset(string $preset, string $kind): AReviewedChoice
    {
        return AReviewedChoice::having(APresetToChoose::named($preset, $kind), self::ofQuality(WhatBecameOfTheChoice::Pending));
    }

    /** The stack's answer to a choice, become this and reviewing a preset this machine would transcode under this name. */
    public static function ofQuality(WhatBecameOfTheChoice $became, string $offer = self::OFFER): TheQualityChosen
    {
        return TheQualityChosen::reported(
            ThePresetsInForce::of(),
            WhatMusicIsSetTo::unset(),
            $became,
            customised: false,
            offered: WhatAChoiceMayBeMadeFrom::of(WordsToChooseFrom::under('presets'), WordsToChooseFrom::under('formats'), WordsToChooseFrom::under('media_types')),
            changes: '',
        )->proposing(APresetInForce::reported('movies', 'Maximum', '4K where it exists', '2160p, HDR kept', '~15 GB', 'Most clients cannot play it directly', transcodesHere: true), AnOffer::named($offer));
    }
}
