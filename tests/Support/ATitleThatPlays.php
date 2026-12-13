<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AnEpisode;
use Modules\Kernel\Api\ASeason;
use Modules\Kernel\Api\ATitle;
use Modules\Kernel\Api\Episodes;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Genres;
use Modules\Kernel\Api\Holding;
use Modules\Kernel\Api\HoldingId;
use Modules\Kernel\Api\HowLongItRuns;
use Modules\Kernel\Api\ItsDetails;
use Modules\Kernel\Api\Location;
use Modules\Kernel\Api\Medium;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\NumberedAs;
use Modules\Kernel\Api\Seasons;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\WhatTheTitleIs;
use Modules\Kernel\Api\WhenItCameOut;
use Modules\Kernel\Api\WhenItWasReleased;
use Modules\Kernel\Api\WhereItPlays;
use Modules\Kernel\Api\Whose;

use function sprintf;
use function str_repeat;

use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AShelfThatWasRead;

/**
 * One film the core says streams at the door, and one series whose episodes do, on one stack, for a member signed in there.
 */
final readonly class ATitleThatPlays
{
    /** The machine it is on. */
    public static function theStack(): Stack
    {
        return Stack::of(
            StackId::of(Nonce::of(str_repeat('p', Nonce::SHORTEST))),
            StackName::of('The loft'),
            Address::of('https://192.168.1.42:8443'),
            Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
        );
    }

    /** Where the core says a title streams from, at the door. */
    public static function streamingAtTheDoor(string $id): WhereItPlays
    {
        return WhereItPlays::at(Location::of(sprintf('https://192.168.1.42:8920/Videos/%s/master.m3u8', $id)), Fingerprint::of(str_repeat('d', Fingerprint::CHARACTERS)));
    }

    /** The film, as the core answers it: `a1`, streaming at the door. */
    public static function alien(): ATitle
    {
        return ATitle::of(Holding::of(HoldingId::called('a1'), 'Alien', Medium::Film, WhenItCameOut::in(1979)), ItsDetails::of('A crew meets something on the way home.', HowLongItRuns::minutes(117), Genres::of('Horror'), '', WhenItWasReleased::unstated()), self::streamingAtTheDoor('a1'), Seasons::none());
    }

    /** The series, as the core answers it: `a1`, which does not stream itself, and its episodes `e1` and `e2`, which do. */
    public static function slowHorses(): ATitle
    {
        return ATitle::of(Holding::of(HoldingId::called('a1'), 'Slow Horses', Medium::Series, WhenItCameOut::in(2022)), ItsDetails::of('', HowLongItRuns::unstated(), Genres::of(), '', WhenItWasReleased::unstated()), WhereItPlays::doesNotStream(), Seasons::of(ASeason::of('Season 1', Episodes::of(
            AnEpisode::of(HoldingId::called('e1'), 'Failure\'s Contagious', NumberedAs::number(1), HowLongItRuns::minutes(49), '', self::streamingAtTheDoor('e1')),
            AnEpisode::of(HoldingId::called('e2'), 'Work Drinks', NumberedAs::number(2), HowLongItRuns::minutes(47), '', self::streamingAtTheDoor('e2')),
        ))));
    }

    /** A shelf that answers the film when it is asked for. */
    public static function onTheShelf(): AShelfThatWasRead
    {
        return AShelfThatWasRead::holdingNothing()->answeringTheTitle(WhatTheTitleIs::told(self::alien()));
    }

    /** A shelf that answers the series when it is asked for. */
    public static function theSeriesOnTheShelf(): AShelfThatWasRead
    {
        return AShelfThatWasRead::holdingNothing()->answeringTheTitle(WhatTheTitleIs::told(self::slowHorses()));
    }

    /** A keychain holding a session on its stack, Ada's unless a test says whose. */
    public static function signedIn(?Whose $whose = null): AKeychainInMemory
    {
        $keychain = AKeychainInMemory::working();
        $keychain->keep(self::theStack()->id(), Session::of('a-session-not-a-secret'), $whose ?? Whose::member('ada'));

        return $keychain;
    }
}
