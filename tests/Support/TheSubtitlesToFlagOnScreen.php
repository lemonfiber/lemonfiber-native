<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Household\Internal\TheSubtitlesToFlag;
use Modules\Kernel\Api\FlaggingASubtitle;
use Modules\Kernel\Api\ListingSubtitleLanguages;
use Modules\Kernel\Api\SecureStorage;
use Tests\Support\Fakes\AHouseThatNamesItsLanguages;
use Tests\Support\Fakes\AHouseThatTakesFlags;
use Tests\Support\Fakes\AKeychainInMemory;

/**
 * Flagging a wrong subtitle, put together over fakes: the keychain a screen signs in from, a house naming its subtitle languages and one taking flags.
 *
 * A house naming no language unless a test says otherwise, so a title's page
 * offers no flag where the test is about something else.
 */
final class TheSubtitlesToFlagOnScreen
{
    public static function over(?SecureStorage $storage = null, ?ListingSubtitleLanguages $house = null, ?FlaggingASubtitle $flagging = null): TheSubtitlesToFlag
    {
        return new TheSubtitlesToFlag(
            $storage ?? AKeychainInMemory::working(),
            $house ?? AHouseThatNamesItsLanguages::naming(),
            $flagging ?? AHouseThatTakesFlags::looking(),
        );
    }
}
