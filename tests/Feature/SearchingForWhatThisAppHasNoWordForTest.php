<?php

declare(strict_types=1);

use Modules\Household\Internal\Screens\AskingForATitle;
use Modules\Household\Internal\Screens\LookingForATitle;
use Modules\Household\Internal\ThePicturesItDraws;
use Modules\Household\Internal\WhatAFoundTitleIsOpenedWith;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AFoundTitle;
use Modules\Kernel\Api\Artwork;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowAnAskWent;
use Modules\Kernel\Api\HowArtworkCame;
use Modules\Kernel\Api\HowTheKindsWent;
use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\UnitOfTitle;
use Modules\Kernel\Api\WhatAnAskBecame;
use Modules\Kernel\Api\WhatAnAskCameTo;
use Modules\Kernel\Api\WhatASearchFound;
use Modules\Kernel\Api\WhatCanBeAskedFor;
use Modules\Kernel\Api\WhenItCameOut;
use Modules\Kernel\Api\WhereAFoundTitleStands;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Kernel\Api\Whose;
use Tests\Support\AnAppSayingItIsInUse;
use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\ArtworkHeldInMemory;
use Tests\Support\Fakes\AStackThatFindsTitles;
use Tests\Support\Fakes\AStackThatTakesAsks;
use Tests\Support\Fakes\AStackWithPosters;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\ThePicturesOnScreen;
use Tests\Support\WhatTheDeviceWouldDraw;

/** The house a member searches, in these cases. */
function theHouseWithWordsThisAppLacks(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('w', Nonce::SHORTEST))),
        StackName::of('Home'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('e', Fingerprint::CHARACTERS)),
    );
}

/** A keychain holding a member's session for that house. */
function aMemberSignedInWhereWordsAreLacking(): AKeychainInMemory
{
    $keychain = AKeychainInMemory::working();
    $keychain->keep(theHouseWithWordsThisAppLacks()->id(), Session::of('a-session-not-a-secret'), Whose::member('sanne'));

    return $keychain;
}

/** The Search tab, asking that house. */
function theSearchTabWhereWordsAreLacking(AStackThatFindsTitles $finding, ?ThePicturesItDraws $pictures = null): LookingForATitle
{
    $keychain = aMemberSignedInWhereWordsAreLacking();
    $screen = new LookingForATitle($finding, $pictures ?? ThePicturesOnScreen::none(), $keychain, AroundThePhone::holding(StacksInMemory::holding(theHouseWithWordsThisAppLacks()), storage: $keychain), new AppsSettingsThatOpen(), AnAppSayingItIsInUse::over());
    $screen->setParams(['stack' => theHouseWithWordsThisAppLacks()->id()->stored()]);

    return $screen;
}

/** A found title's page, opened from its search row with the words that row carried. */
function theFoundPageWhereWordsAreLacking(AStackThatTakesAsks $asking, AFoundTitle $title, ?ThePicturesItDraws $pictures = null): AskingForATitle
{
    $keychain = aMemberSignedInWhereWordsAreLacking();
    $screen = new AskingForATitle($asking, $pictures ?? ThePicturesOnScreen::none(), $keychain, SequencedEntropy::counting(), AroundThePhone::holding(StacksInMemory::holding(theHouseWithWordsThisAppLacks()), storage: $keychain), new AppsSettingsThatOpen(), AnAppSayingItIsInUse::over());
    $screen->setParams(['stack' => theHouseWithWordsThisAppLacks()->id()->stored(), 'about' => $title->id()]);
    $screen->setData([
        WhatAFoundTitleIsOpenedWith::Kind->value => $title->kind()->value,
        WhatAFoundTitleIsOpenedWith::Unit->value => $title->among()->unitWord(),
        WhatAFoundTitleIsOpenedWith::Title->value => $title->title(),
        WhatAFoundTitleIsOpenedWith::Stands->value => $title->stands()->value,
    ]);

    return $screen;
}

/** An answer no case here should ever reach. */
function anAnswerNeverAsked(): HowAnAskWent
{
    return HowAnAskWent::answered(WhatAnAskCameTo::answered(WhatAnAskBecame::Waiting, WhetherItWasRehearsed::Rehearsed, 'unused'));
}

it('draws a found title of a kind or unit this app has no word for as such, says to update to ask for it, and asks nothing', function (AFoundTitle $title): void {
    $asking = AStackThatTakesAsks::answering(anAnswerNeverAsked(), anAnswerNeverAsked());
    $page = theFoundPageWhereWordsAreLacking($asking, $title);
    $drawn = WhatTheDeviceWouldDraw::by($page);
    $page->ask();

    expect($drawn->said())->toContain('Rumours', __(TheWordsForSomethingElse::NOT_OFFERED))
        ->and(implode("\n", $drawn->said()))->toContain(__(TheWordsForSomethingElse::SAID))
        ->and($drawn->offers())->not->toContain(__('household.found.ask'))
        ->and($asking->rehearsed())->toBe([])
        ->and($asking->asked())->toBe([]);
})->with([
    'a kind' => [AFoundTitle::listed('mb-1', KindOfTitle::Something, 'Rumours', WhenItCameOut::in(1977), WhereAFoundTitleStands::Askable)],
    'a unit' => [AFoundTitle::curated('mb-1', KindOfTitle::Music, UnitOfTitle::Something, 'Rumours', 'Fleetwood Mac', WhenItCameOut::in(1977), WhereAFoundTitleStands::Askable)],
]);

it('draws no poster of a found title of a kind this app has no word for, and fetches none', function (): void {
    $posters = AStackWithPosters::answering(HowArtworkCame::arrived(Artwork::of('a poster')));
    $page = theFoundPageWhereWordsAreLacking(
        AStackThatTakesAsks::answering(anAnswerNeverAsked(), anAnswerNeverAsked()),
        AFoundTitle::listed('mb-1', KindOfTitle::Something, 'Rumours', WhenItCameOut::in(1977), WhereAFoundTitleStands::Askable),
        new ThePicturesItDraws(ArtworkHeldInMemory::working(), $posters),
    );

    expect($page->pictured())->toBeNull()
        ->and($posters->asked())->toBe(0);
});

it('draws a kind or unit this app has no word for as a chip that cannot be chosen, says to update to choose it, and never searches among it', function (): void {
    $finding = AStackThatFindsTitles::finding(WhatASearchFound::lastly('Asks wait for a yes.'), WhatASearchFound::lastly('Asks wait for a yes.'))->listing(HowTheKindsWent::listed(WhatCanBeAskedFor::listing()
        ->and(KindOfTitle::Film)
        ->and(KindOfTitle::Something, UnitOfTitle::Album)
        ->and(KindOfTitle::Music, UnitOfTitle::Something, UnitOfTitle::Album)));
    $screen = theSearchTabWhereWordsAreLacking($finding);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->offersThatWait())->toContain(__(TheWordsForSomethingElse::SAID))
        ->and($drawn->said())->toContain(__(TheWordsForSomethingElse::NOT_OFFERED));

    $screen->choose(KindOfTitle::Something->value);
    $screen->typed = 'rumours';
    $screen->search();
    $screen->choose('music');
    $music = WhatTheDeviceWouldDraw::by($screen);
    $screen->choose(sprintf('music/%s', UnitOfTitle::Something->value));

    expect($music->offersThatWait())->toContain(__(TheWordsForSomethingElse::SAID))
        ->and($music->offers())->toContain(__('household.search.unit.album'))
        ->and($finding->asked())->toBe(['rumours', 'rumours among music/album', 'rumours']);
});

it('says nothing about updating where every kind and unit the core lists is a word this app has', function (): void {
    $screen = theSearchTabWhereWordsAreLacking(AStackThatFindsTitles::finding(WhatASearchFound::lastly('Asks wait for a yes.'))->listing(HowTheKindsWent::listed(WhatCanBeAskedFor::listing()
        ->and(KindOfTitle::Film)
        ->and(KindOfTitle::Music, UnitOfTitle::Album))));

    expect($screen->choices()->notOffered)->toBe('')
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->not->toContain(__(TheWordsForSomethingElse::NOT_OFFERED));
});
