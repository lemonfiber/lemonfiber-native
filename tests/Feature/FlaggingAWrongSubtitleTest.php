<?php

declare(strict_types=1);

use Modules\Household\Internal\Screens\WhatThisTitleIs;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AnEpisode;
use Modules\Kernel\Api\ASeason;
use Modules\Kernel\Api\ATitle;
use Modules\Kernel\Api\Episodes;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\FlaggingASubtitle;
use Modules\Kernel\Api\Genres;
use Modules\Kernel\Api\Holding;
use Modules\Kernel\Api\HoldingId;
use Modules\Kernel\Api\HowFlaggingASubtitleWent;
use Modules\Kernel\Api\HowLongItRuns;
use Modules\Kernel\Api\ItsDetails;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\ListingSubtitleLanguages;
use Modules\Kernel\Api\Medium;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\NumberedAs;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\SayingASubtitleIsWrong;
use Modules\Kernel\Api\Seasons;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\WhatCameOfTheFlag;
use Modules\Kernel\Api\WhatTheHouseholdWasTold;
use Modules\Kernel\Api\WhatTheTitleIs;
use Modules\Kernel\Api\WhenItCameOut;
use Modules\Kernel\Api\WhenItWasReleased;
use Modules\Kernel\Api\WhereItPlays;
use Modules\Kernel\Api\WhetherItIsOffered;
use Modules\Kernel\Api\Whose;
use Tests\Support\AnAppSayingItIsInUse;
use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\AHouseThatNamesItsLanguages;
use Tests\Support\Fakes\AHouseThatTakesFlags;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AShelfThatWasRead;
use Tests\Support\Fakes\AStackThatOffers;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\ThePicturesOnScreen;
use Tests\Support\TheSubtitlesToFlagOnScreen;
use Tests\Support\TheTitlesOnScreen;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheDeviceWouldDraw;

// A member says the subtitle on a film or an episode of theirs is wrong, from
// the title's page, in one of the household's subtitle languages, and is told
// in household words what came of it.

/** The house the title is in. Named for this file. */
function aHouseToFlagASubtitleIn(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('s', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.43:8443'),
        Fingerprint::of(str_repeat('e', Fingerprint::CHARACTERS)),
    );
}

/** A film on the member's shelf. */
function aFilmWithSubtitles(): ATitle
{
    return ATitle::of(
        Holding::of(HoldingId::called('a1'), 'Alien', Medium::Film, WhenItCameOut::in(1979)),
        ItsDetails::of('', HowLongItRuns::unstated(), Genres::of(), '', WhenItWasReleased::unstated()),
        WhereItPlays::doesNotStream(),
        Seasons::none(),
    );
}

/** A series of one season and two episodes. */
function aSeriesWithSubtitles(): ATitle
{
    return ATitle::of(
        Holding::of(HoldingId::called('s1'), 'Slow Horses', Medium::Series, WhenItCameOut::in(2022)),
        ItsDetails::of('', HowLongItRuns::unstated(), Genres::of(), '', WhenItWasReleased::unstated()),
        WhereItPlays::doesNotStream(),
        Seasons::of(ASeason::of('Season 1', Episodes::of(
            AnEpisode::of(HoldingId::called('e1'), 'Failure\'s Contagious', NumberedAs::number(1), HowLongItRuns::unstated(), '', WhereItPlays::doesNotStream()),
            AnEpisode::of(HoldingId::called('e2'), 'Work Drinks', NumberedAs::number(2), HowLongItRuns::unstated(), '', WhereItPlays::doesNotStream()),
        ))),
    );
}

/** A house saying this of flagging a subtitle, and that it offers everything else. */
function aHouseSayingOfFlags(WhetherItIsOffered $said): AStackThatOffers
{
    return AStackThatOffers::onTheStack(aHouseToFlagASubtitleIn()->id(), WhetherItIsOffered::Offered, [
        SayingASubtitleIsWrong::FlagIt->asked() => $said,
    ]);
}

/** The title's page for `$title`, signed in as a member, over a house naming English and Dutch and offering flags unless a test says otherwise. */
function aPageToFlagOn(
    ATitle $title,
    ?FlaggingASubtitle $flagging = null,
    ?ListingSubtitleLanguages $house = null,
    WhetherItIsOffered $offered = WhetherItIsOffered::Offered,
    ?AKeychainInMemory $keychain = null,
): WhatThisTitleIs {
    $stack = aHouseToFlagASubtitleIn();
    $keychain ??= AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::member('ada'));
    $watching = AShelfThatWasRead::holdingNothing()->answeringTheTitle(WhatTheTitleIs::told($title));

    $page = new WhatThisTitleIs(
        $watching,
        ThePicturesOnScreen::none(),
        $keychain,
        TheTitlesOnScreen::over($watching, $keychain),
        AroundThePhone::holding(StacksInMemory::holding($stack), storage: $keychain, offering: aHouseSayingOfFlags($offered)),
        new AppsSettingsThatOpen(),
        AnAppSayingItIsInUse::over(),
        TheSubtitlesToFlagOnScreen::over($keychain, $house ?? AHouseThatNamesItsLanguages::naming('English', 'Dutch'), $flagging),
    );
    $page->setParams(['stack' => $stack->id()->stored(), 'about' => $title->holding()->id()->named()]);

    return $page;
}

/** How many times the page offers flagging a subtitle. */
function flagsOfferedOn(WhatThisTitleIs $page): int
{
    return count(array_keys(WhatTheDeviceWouldDraw::by($page)->said(), __('household.subtitle_flag.open'), strict: true));
}

it('offers flagging a film\'s subtitle only where the house offers it and names a language to flag in', function (WhetherItIsOffered $said, ListingSubtitleLanguages $house, int $offered): void {
    expect(flagsOfferedOn(aPageToFlagOn(aFilmWithSubtitles(), house: $house, offered: $said)))->toBe($offered);
})->with([
    'it says so and names its languages' => [WhetherItIsOffered::Offered, AHouseThatNamesItsLanguages::naming('English'), 1],
    'it names no language' => [WhetherItIsOffered::Offered, AHouseThatNamesItsLanguages::naming(), 0],
    'its languages could not be read' => [WhetherItIsOffered::Offered, AHouseThatNamesItsLanguages::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)), 0],
    'it cannot' => [WhetherItIsOffered::NeedsANewerLemonfiber, AHouseThatNamesItsLanguages::naming('English'), 0],
    'it could not be asked' => [WhetherItIsOffered::NotKnown, AHouseThatNamesItsLanguages::naming('English'), 0],
    'it is not this account\'s' => [WhetherItIsOffered::NotTheirs, AHouseThatNamesItsLanguages::naming('English'), 0],
]);

it('offers it on every episode of a series, and not on the series as a whole', function (): void {
    $page = aPageToFlagOn(aSeriesWithSubtitles());

    expect(flagsOfferedOn($page))->toBe(2);

    $page->flagTheSubtitlesOf('s1');

    expect($page->flagging)->toBe('');
});

it('opens the house\'s languages over the page, and closes them without sending anything', function (): void {
    $house = AHouseThatTakesFlags::looking();
    $page = aPageToFlagOn(aFilmWithSubtitles(), $house);

    expect((string) json_encode(WhatTheDeviceWouldDraw::tree($page)))->not->toContain(__('household.subtitle_flag.how'));

    $page->flagTheSubtitlesOf('a1');
    $drawn = (string) json_encode(WhatTheDeviceWouldDraw::tree($page));

    expect($page->flagging)->toBe('a1')
        ->and($drawn)->toContain(__('household.subtitle_flag.title', ['title' => 'Alien']), __('household.subtitle_flag.how'), 'English', 'Dutch');

    $page->keepTheSubtitles();

    expect($page->flagging)->toBe('')
        ->and($house->sent())->toBe([]);
});

it('opens nothing for an id the page does not show', function (): void {
    $page = aPageToFlagOn(aFilmWithSubtitles());

    $page->flagTheSubtitlesOf('somewhere-else');

    expect($page->flagging)->toBe('');
});

it('sends the film and the language chosen, and says what came of it in that language', function (WhatCameOfTheFlag $came, string $said): void {
    $house = AHouseThatTakesFlags::answering(HowFlaggingASubtitleWent::answered($came));
    $page = aPageToFlagOn(aFilmWithSubtitles(), $house);
    $page->flagTheSubtitlesOf('a1');

    $page->flagIn('nl');

    expect($house->sent())->toBe([['a1', 'nl']])
        ->and((string) json_encode(WhatTheDeviceWouldDraw::tree($page)))->toContain(__($said, ['language' => 'Dutch']));
})->with([
    'another is looked for' => [WhatCameOfTheFlag::Looking, 'household.subtitle_flag.looking'],
    'none was placed' => [WhatCameOfTheFlag::NonePlaced, 'household.subtitle_flag.none_placed'],
]);

it('sends an episode by its own id, named for the episode', function (): void {
    $house = AHouseThatTakesFlags::looking();
    $page = aPageToFlagOn(aSeriesWithSubtitles(), $house);

    $page->flagTheSubtitlesOf('e2');
    $page->flagIn('en');

    expect($house->sent())->toBe([['e2', 'en']])
        ->and((string) json_encode(WhatTheDeviceWouldDraw::tree($page)))->toContain(__('household.subtitle_flag.title', ['title' => 'Work Drinks']));
});

it('sends nothing for a language the house did not name, or with nothing open', function (): void {
    $house = AHouseThatTakesFlags::looking();
    $page = aPageToFlagOn(aFilmWithSubtitles(), $house);

    $page->flagIn('en');
    $page->flagTheSubtitlesOf('a1');
    $page->flagIn('fr');
    $page->flagIn('not a language');

    expect($house->sent())->toBe([])
        ->and($page->flagged)->toBeNull();
});

it('says what stood in the way, in the house\'s words, where the house would not take the flag', function (): void {
    $refused = Obstacle::of(KindOfObstacle::StackDidNotAnswer)->withWhatTheHouseholdWasTold(WhatTheHouseholdWasTold::said('That subtitle can\'t be flagged right now.', 'Try again later'));
    $page = aPageToFlagOn(aFilmWithSubtitles(), AHouseThatTakesFlags::answering(HowFlaggingASubtitleWent::refused($refused)));
    $page->flagTheSubtitlesOf('a1');

    $page->flagIn('en');
    $drawn = (string) json_encode(WhatTheDeviceWouldDraw::tree($page));

    expect($drawn)->toContain('That subtitle can\'t be flagged right now.', 'Try again later')
        ->and($drawn)->not->toContain(__('household.subtitle_flag.looking', ['language' => 'English']));
});

it('lets go of a session the house refused', function (): void {
    $keychain = AKeychainInMemory::working();
    $page = aPageToFlagOn(aFilmWithSubtitles(), AHouseThatTakesFlags::answering(HowFlaggingASubtitleWent::refused(Obstacle::of(KindOfObstacle::CredentialWasRefused))), keychain: $keychain);
    $page->flagTheSubtitlesOf('a1');

    $page->flagIn('en');

    expect($page->flagged?->stopped?->endsTheSession())->toBeTrue()
        ->and($keychain->resume(aHouseToFlagASubtitleIn()->id())->either(
            held: static fn(): TheWordCarriedOut => new TheWordCarriedOut('held'),
            notHeld: static fn(): TheWordCarriedOut => new TheWordCarriedOut('gone'),
        )->said)->toBe('gone');
});

it('asks the house for its languages again once the page is asked again', function (): void {
    $page = aPageToFlagOn(aFilmWithSubtitles());
    $page->subtitlesToFlag();

    expect($page->flaggableIn)->not->toBeNull();

    $page->again();

    expect($page->flaggableIn)->toBeNull();
});
