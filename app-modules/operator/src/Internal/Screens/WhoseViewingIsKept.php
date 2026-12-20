<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\Concealed;
use Modules\Kernel\Api\EnteringASecret;
use Modules\Kernel\Api\HearingTheJobs;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\SettingWhatServicesRead;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Operator\Internal\AFewOfTheCoresSettings;
use Modules\Operator\Internal\AwaitsAnOutcome;
use Modules\Operator\Internal\ChangesASetting;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\SetsAFewOfTheCoresSettings;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * The stack's two settings for counting what is played: whether members' viewing history is kept, and how many days playback is kept.
 *
 * Drawn and changed as {@see SetsAFewOfTheCoresSettings} says.
 */
#[Lazy]
#[Concealed]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class WhoseViewingIsKept extends NativeComponent implements AwaitsAnOutcome
{
    use WritesItsTaps;
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use ChangesASetting, FindsItsWayAround {
        ChangesASetting::letGoOfWhatElseItHears insteadof FindsItsWayAround;
    }
    use SetsAFewOfTheCoresSettings;
    use DrawsItsTemplate;

    public function __construct(
        protected readonly SettingWhatServicesRead $tuning,
        protected readonly SecureStorage $storage,
        protected readonly EnteringASecret $keeping,
        protected readonly TheWayAround $around,
        protected readonly TheAppsSettings $settings,
        protected readonly WhatItListensWith $listening,
        protected readonly HearingTheJobs $hearingTheJobs,
    ) {}

    public function theFew(): AFewOfTheCoresSettings
    {
        return AFewOfTheCoresSettings::CountingPlayback;
    }
}
