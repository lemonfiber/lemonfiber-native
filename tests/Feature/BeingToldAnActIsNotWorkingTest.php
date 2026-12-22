<?php

declare(strict_types=1);

use Modules\Household\Internal\Playing\TheChannelOnScreen;
use Modules\Household\Internal\Screens\AskingForATitle;
use Modules\Household\Internal\Screens\LookingForATitle;
use Modules\Household\Internal\Screens\WhatIsOnLiveTv;
use Modules\Household\Internal\Screens\WhatThisTitleIs;
use Modules\Household\Internal\Screens\WhatYouCanWatch;
use Modules\Household\Internal\TheLiveTvGuide;
use Modules\Household\Internal\WhatAFoundTitleIsOpenedWith;
use Modules\Kernel\Api\AChannel;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AFoundTitle;
use Modules\Kernel\Api\AMembersAct;
use Modules\Kernel\Api\AnActNotWorking;
use Modules\Kernel\Api\ATitle;
use Modules\Kernel\Api\ChannelId;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Genres;
use Modules\Kernel\Api\Holding;
use Modules\Kernel\Api\HoldingId;
use Modules\Kernel\Api\HowAnAskWent;
use Modules\Kernel\Api\HowLongItRuns;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ItsDetails;
use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\Medium;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Seasons;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Shelf;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheActsNotWorking;
use Modules\Kernel\Api\TheChannels;
use Modules\Kernel\Api\TheGuide;
use Modules\Kernel\Api\WhatAnAskBecame;
use Modules\Kernel\Api\WhatAnAskCameTo;
use Modules\Kernel\Api\WhatASearchFound;
use Modules\Kernel\Api\WhatTheHouseholdWasTold;
use Modules\Kernel\Api\WhatTheTitleIs;
use Modules\Kernel\Api\WhenItCameOut;
use Modules\Kernel\Api\WhenItWasReleased;
use Modules\Kernel\Api\WhereAFoundTitleStands;
use Modules\Kernel\Api\WhereItPlays;
use Modules\Kernel\Api\WhetherItIsOffered;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Kernel\Api\Whose;
use Tests\Support\AMemberOnTheirProfile;
use Tests\Support\AnAppSayingItIsInUse;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AHouseThatNamesItsLanguages;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AMemberWhoIsOwed;
use Tests\Support\Fakes\APlayerOnAHandset;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AShelfThatWasRead;
use Tests\Support\Fakes\AStackThatFindsTitles;
use Tests\Support\Fakes\AStackThatOffers;
use Tests\Support\Fakes\AStackThatTakesAsks;
use Tests\Support\Fakes\ATunerThatAnswered;
use Tests\Support\Fakes\AZoneThatIsSet;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\TheChannelsOnScreen;
use Tests\Support\ThePicturesOnScreen;
use Tests\Support\TheSubtitlesToFlagOnScreen;
use Tests\Support\TheTitlesOnScreen;
use Tests\Support\WhatTheDeviceWouldDraw;

// A member is told, where an act of theirs is offered, that the house says it
// is not working right now: in the core's sentence and remedy as written, and
// only of an act the core names.

/** The house these screens are about. Named for this file. */
function aHouseWithAnActNotWorking(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('w', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.44:8443'),
        Fingerprint::of(str_repeat('d', Fingerprint::CHARACTERS)),
    );
}

/** A keychain signed in to that house as a member. */
function aMemberOfTheHouseWithAnActNotWorking(): AKeychainInMemory
{
    $keychain = AKeychainInMemory::working();
    $keychain->keep(aHouseWithAnActNotWorking()->id(), Session::of('a-session-not-a-secret'), Whose::member('ada'));

    return $keychain;
}

/** What the core says of one act, in words this file tells apart from every other act's. */
function whatTheCoreSaysOf(AMembersAct $act): AnActNotWorking
{
    return AnActNotWorking::said($act, WhatTheHouseholdWasTold::said(
        sprintf('Doing %s isn\'t working right now, and whoever runs the house has been told.', $act->value),
        sprintf('Try %s again a little later.', $act->value),
    ));
}

/** The house offering everything, and saying these acts are not working. */
function aHouseSayingTheseAreNotWorking(AMembersAct ...$acts): AStackThatOffers
{
    return AStackThatOffers::onTheStack(aHouseWithAnActNotWorking()->id(), WhetherItIsOffered::Offered)
        ->stallingOn(aHouseWithAnActNotWorking()->id(), TheActsNotWorking::these(...array_map(whatTheCoreSaysOf(...), $acts)));
}

/** A film the core states no location for. */
function aFilmToPlay(): ATitle
{
    return ATitle::of(
        Holding::of(HoldingId::called('a1'), 'Alien', Medium::Film, WhenItCameOut::in(1979)),
        ItsDetails::of('A crew answers a distress call.', HowLongItRuns::unstated(), Genres::of(), '', WhenItWasReleased::unstated()),
        WhereItPlays::doesNotStream(),
        Seasons::none(),
    );
}

/** The film's page, over a house saying what it says. */
function theFilmsPageOver(AStackThatOffers $offering): WhatThisTitleIs
{
    $keychain = aMemberOfTheHouseWithAnActNotWorking();
    $watching = AShelfThatWasRead::holdingNothing()->answeringTheTitle(WhatTheTitleIs::told(aFilmToPlay()));
    $page = new WhatThisTitleIs(
        $watching,
        ThePicturesOnScreen::none(),
        $keychain,
        TheTitlesOnScreen::over($watching, $keychain),
        AroundThePhone::holding(StacksInMemory::holding(aHouseWithAnActNotWorking()), storage: $keychain, offering: $offering),
        new AppsSettingsThatOpen(),
        AnAppSayingItIsInUse::over(),
        TheSubtitlesToFlagOnScreen::over($keychain, AHouseThatNamesItsLanguages::naming()),
    );
    $page->setParams(['stack' => aHouseWithAnActNotWorking()->id()->stored(), 'about' => 'a1']);

    return $page;
}

/** The guide, over a house saying what it says. */
function theGuideOver(AStackThatOffers $offering): WhatIsOnLiveTv
{
    $keychain = aMemberOfTheHouseWithAnActNotWorking();
    $tuner = ATunerThatAnswered::listing(TheChannels::these())->guiding(TheGuide::of());
    $screen = new WhatIsOnLiveTv(
        new TheLiveTvGuide($keychain, $tuner, AZoneThatIsSet::to('UTC'), FrozenClock::at(Instant::atEpochSeconds(1_893_442_200))),
        TheChannelsOnScreen::over($tuner, $keychain, APlayerOnAHandset::working(), new TheChannelOnScreen()),
        AroundThePhone::holding(StacksInMemory::holding(aHouseWithAnActNotWorking()), storage: $keychain, offering: $offering),
        new AppsSettingsThatOpen(),
        AnAppSayingItIsInUse::over(),
    );
    $screen->setParams(['stack' => aHouseWithAnActNotWorking()->id()->stored()]);

    return $screen;
}

/** Home, with a film on the shelf and a channel on the Live TV shelf, over a house saying what it says. */
function theHomeOver(AStackThatOffers $offering): WhatYouCanWatch
{
    $keychain = aMemberOfTheHouseWithAnActNotWorking();
    $watching = AShelfThatWasRead::holding(Shelf::of(Holding::of(HoldingId::called('a1'), 'Alien', Medium::Film, WhenItCameOut::in(1979))));
    $player = APlayerOnAHandset::working();
    $home = new WhatYouCanWatch(
        $watching,
        ThePicturesOnScreen::none(),
        AMemberWhoIsOwed::owedNothing(),
        $keychain,
        TheTitlesOnScreen::over($watching, $keychain, $player),
        TheChannelsOnScreen::over(ATunerThatAnswered::listing(TheChannels::these(AChannel::withNothingSaid(ChannelId::called('c1'), 'NPO 1', '1'))), $keychain, $player, new TheChannelOnScreen()),
        AroundThePhone::holding(StacksInMemory::holding(aHouseWithAnActNotWorking()), storage: $keychain, offering: $offering),
        new AppsSettingsThatOpen(),
        AnAppSayingItIsInUse::over(),
    );
    $home->setParams(['stack' => aHouseWithAnActNotWorking()->id()->stored()]);

    return $home;
}

/** Dune's page, opened from its search row, over a house saying what it says. */
function theAskingPageOver(AStackThatOffers $offering): AskingForATitle
{
    $keychain = aMemberOfTheHouseWithAnActNotWorking();
    $rehearsed = HowAnAskWent::answered(WhatAnAskCameTo::answered(WhatAnAskBecame::Waiting, WhetherItWasRehearsed::Rehearsed, 'Asking for it waits for a yes.'));
    $page = new AskingForATitle(
        AStackThatTakesAsks::answering($rehearsed, $rehearsed),
        ThePicturesOnScreen::none(),
        $keychain,
        SequencedEntropy::counting(),
        AroundThePhone::holding(StacksInMemory::holding(aHouseWithAnActNotWorking()), storage: $keychain, offering: $offering),
        new AppsSettingsThatOpen(),
        AnAppSayingItIsInUse::over(),
    );
    $page->setParams(['stack' => aHouseWithAnActNotWorking()->id()->stored(), 'about' => '438631']);
    $page->setData([
        WhatAFoundTitleIsOpenedWith::Kind->value => KindOfTitle::Film->value,
        WhatAFoundTitleIsOpenedWith::Title->value => 'Dune',
        WhatAFoundTitleIsOpenedWith::Year->value => '2021',
        WhatAFoundTitleIsOpenedWith::Stands->value => WhereAFoundTitleStands::Askable->value,
        WhatAFoundTitleIsOpenedWith::Vouched->value => 'a-signed-dune',
    ]);

    return $page;
}

/** The Search tab, searched for Dune, over a house saying what it says. */
function theSearchSearchedOver(AStackThatOffers $offering): LookingForATitle
{
    $keychain = aMemberOfTheHouseWithAnActNotWorking();
    $screen = new LookingForATitle(
        AStackThatFindsTitles::finding(WhatASearchFound::lastly('', AFoundTitle::listed('438631', KindOfTitle::Film, 'Dune', WhenItCameOut::in(2021), WhereAFoundTitleStands::Askable))),
        ThePicturesOnScreen::none(),
        $keychain,
        AroundThePhone::holding(StacksInMemory::holding(aHouseWithAnActNotWorking()), storage: $keychain, offering: $offering),
        new AppsSettingsThatOpen(),
        AnAppSayingItIsInUse::over(),
    );
    $screen->setParams(['stack' => aHouseWithAnActNotWorking()->id()->stored()]);
    $screen->typed = 'dune';
    $screen->search();

    return $screen;
}

/**
 * Where a line is drawn among what a screen says, and -1 where it is not drawn at all.
 *
 * @param list<string> $said
 */
function whereTheLineIsDrawn(array $said, string $line): int
{
    $at = array_search($line, $said, strict: true);

    return $at === false ? -1 : $at;
}

/** Where a word sits in what a screen draws, and -1 where it is not drawn at all. */
function whereTheWordsAreDrawn(string $drawn, string $words): int
{
    $at = strpos($drawn, $words);

    return $at === false ? -1 : $at;
}

it('tells a member beside Play that playing is not working, in the core\'s sentence and remedy as written', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theFilmsPageOver(aHouseSayingTheseAreNotWorking(AMembersAct::Play)))->said();
    $play = whereTheLineIsDrawn($said, Catalogue::line('household.title.play'));
    $told = whereTheLineIsDrawn($said, 'Doing play isn\'t working right now, and whoever runs the house has been told.');

    expect($play)->toBeGreaterThan(-1)
        ->and($told)->toBeGreaterThan($play)
        ->and($told)->toBeLessThan(whereTheLineIsDrawn($said, 'A crew answers a distress call.'))
        ->and($said)->toContain('Try play again a little later.');
});

it('tells a member nothing beside Play where the house names no act, or only acts the page does not offer', function (AStackThatOffers $offering): void {
    $said = WhatTheDeviceWouldDraw::by(theFilmsPageOver($offering))->said();

    expect($said)->toContain(__('household.title.play'))
        ->and(implode("\n", $said))->not->toContain('isn\'t working right now')
        ->and(implode("\n", $said))->not->toContain('a little later');
})->with([
    'no act at all' => [aHouseSayingTheseAreNotWorking()],
    'asking, live TV and signing in' => [aHouseSayingTheseAreNotWorking(AMembersAct::Ask, AMembersAct::LiveTv, AMembersAct::SignIn)],
]);

it('tells a member on the guide that live TV is not working, and nothing of an act the guide does not offer', function (): void {
    $stalled = WhatTheDeviceWouldDraw::by(theGuideOver(aHouseSayingTheseAreNotWorking(AMembersAct::LiveTv, AMembersAct::Play)))->said();
    $working = WhatTheDeviceWouldDraw::by(theGuideOver(aHouseSayingTheseAreNotWorking(AMembersAct::Play)))->said();

    expect($stalled)->toContain('Doing live-tv isn\'t working right now, and whoever runs the house has been told.', 'Try live-tv again a little later.')
        ->and($stalled)->not->toContain('Doing play isn\'t working right now, and whoever runs the house has been told.')
        ->and(implode("\n", $working))->not->toContain('isn\'t working right now');
});

it('tells a member on what they searched for that asking is not working, and nothing where it is', function (): void {
    $stalled = WhatTheDeviceWouldDraw::by(theSearchSearchedOver(aHouseSayingTheseAreNotWorking(AMembersAct::Ask)))->said();
    $working = WhatTheDeviceWouldDraw::by(theSearchSearchedOver(aHouseSayingTheseAreNotWorking(AMembersAct::Play)))->said();

    expect($stalled)->toContain('Doing ask isn\'t working right now, and whoever runs the house has been told.', 'Try ask again a little later.', 'Dune')
        ->and(implode("\n", $working))->not->toContain('isn\'t working right now')
        ->and($working)->toContain('Dune');
});

it('tells a member on Home that playing and live TV are not working, each where it is offered', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theHomeOver(aHouseSayingTheseAreNotWorking(AMembersAct::Play, AMembersAct::LiveTv)))->said();
    $played = whereTheLineIsDrawn($said, 'Doing play isn\'t working right now, and whoever runs the house has been told.');
    $live = whereTheLineIsDrawn($said, Catalogue::line('household.live.heading'));
    $tuned = whereTheLineIsDrawn($said, 'Doing live-tv isn\'t working right now, and whoever runs the house has been told.');

    expect($played)->toBeGreaterThan(-1)
        ->and($live)->toBeGreaterThan($played)
        ->and($tuned)->toBe($live + 1)
        ->and($said)->toContain('Try play again a little later.', 'Try live-tv again a little later.');
});

it('tells a member nothing on Home where the house names neither act', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theHomeOver(aHouseSayingTheseAreNotWorking(AMembersAct::Ask, AMembersAct::SignIn)))->said();

    expect($said)->toContain(__('household.live.heading'))
        ->and(implode("\n", $said))->not->toContain('isn\'t working right now');
});

it('names no act not working where this phone holds no session for the house', function (): void {
    $around = AroundThePhone::holding(StacksInMemory::holding(aHouseWithAnActNotWorking()), storage: AKeychainInMemory::working(), offering: aHouseSayingTheseAreNotWorking(AMembersAct::Play));

    expect($around->whatIsNotWorking(aHouseWithAnActNotWorking()))->toHaveCount(0);
});

it('tells a member on a title\'s page that asking is not working, above Ask, and nothing where it is', function (): void {
    $stalled = WhatTheDeviceWouldDraw::by(theAskingPageOver(aHouseSayingTheseAreNotWorking(AMembersAct::Ask)))->said();
    $working = WhatTheDeviceWouldDraw::by(theAskingPageOver(aHouseSayingTheseAreNotWorking(AMembersAct::Play, AMembersAct::LiveTv)))->said();
    $told = whereTheLineIsDrawn($stalled, 'Doing ask isn\'t working right now, and whoever runs the house has been told.');

    expect($told)->toBeGreaterThan(-1)
        ->and($told)->toBeLessThan(whereTheLineIsDrawn($stalled, Catalogue::line('household.found.ask')))
        ->and($stalled)->toContain('Asking for it waits for a yes.', 'Try ask again a little later.')
        ->and($working)->toContain(__('household.found.ask'))
        ->and(implode("\n", $working))->not->toContain('isn\'t working right now');
});

it('tells a member beside letting a device in that signing in is not working, and nothing where it is', function (): void {
    $phone = new AMemberOnTheirProfile(aHouseWithAnActNotWorking());
    $stalled = $phone->profileOf(aHouseWithAnActNotWorking(), offering: aHouseSayingTheseAreNotWorking(AMembersAct::SignIn, AMembersAct::Play));
    $stalled->watchOnAnotherDevice();
    $working = $phone->profileOf(aHouseWithAnActNotWorking(), offering: aHouseSayingTheseAreNotWorking(AMembersAct::Play, AMembersAct::Ask, AMembersAct::LiveTv));
    $working->watchOnAnotherDevice();
    $drawn = (string) json_encode(WhatTheDeviceWouldDraw::tree($stalled));
    $told = whereTheWordsAreDrawn($drawn, 'Doing sign-in isn');
    $stillDrawn = (string) json_encode(WhatTheDeviceWouldDraw::tree($working));

    expect($drawn)->toContain('Try sign-in again a little later.')
        ->and($told)->toBeGreaterThan(-1)
        ->and($told)->toBeLessThan(whereTheWordsAreDrawn($drawn, '"Let it in"'))
        ->and($drawn)->not->toContain('Doing play isn')
        ->and($stillDrawn)->toContain('"Let it in"')
        ->and($stillDrawn)->not->toContain('Doing sign-in isn', 'Try sign-in again a little later.');
});
