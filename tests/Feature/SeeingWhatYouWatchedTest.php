<?php

declare(strict_types=1);

use Modules\Household\Internal\Screens\WhatYouWatched;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\APlayTheyWatched;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HidingWhatTheyWatched;
use Modules\Kernel\Api\HowFarTheyGot;
use Modules\Kernel\Api\HowTheirHistoryIsKept;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Medium;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\ThePlaysTheyWatched;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatTheyWatched;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhetherItIsOffered;
use Modules\Kernel\Api\Whose;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeRouter;
use Tests\Support\AnAppSayingItIsInUse;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatKeepsWhatTheyWatched;
use Tests\Support\Fakes\AStackThatOffers;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

/** When the screen is drawn, in these tests. */
const WHEN_WHAT_THEY_WATCHED_IS_READ = 1_795_563_600;

function theStackAMemberWatchedOn(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('w', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('e', Fingerprint::CHARACTERS)),
    );
}

/**
 * @param array<string, string> $with
 */
function aWatchedLine(string $key, array $with = []): string
{
    return Catalogue::words()->for($key, $with);
}

/** A history kept from two days ago: an episode part watched an hour ago, two the server numbered less, a film finished yesterday, and one the server gave no figure for. */
function whatRobinWatched(): WhatTheyWatched
{
    return WhatTheyWatched::answered(
        HowTheirHistoryIsKept::Kept,
        WhenItSays::at(Instant::atEpochSeconds(WHEN_WHAT_THEY_WATCHED_IS_READ - 172_800)),
        ThePlaysTheyWatched::these(
            APlayTheyWatched::ofANumberedEpisode('The Long Night', 'Spring Tide', 2, 5, Instant::atEpochSeconds(WHEN_WHAT_THEY_WATCHED_IS_READ - 3_600), HowFarTheyGot::partly(40)),
            APlayTheyWatched::ofAnEpisodeNumberedAlone('Stray', 'Spring Tide', 3, Instant::atEpochSeconds(WHEN_WHAT_THEY_WATCHED_IS_READ - 7_200), HowFarTheyGot::finished()),
            APlayTheyWatched::ofAnEpisode('Pilot', 'Spring Tide', Instant::atEpochSeconds(WHEN_WHAT_THEY_WATCHED_IS_READ - 9_000), HowFarTheyGot::finished()),
            APlayTheyWatched::of('Sintel', Medium::Film, Instant::atEpochSeconds(WHEN_WHAT_THEY_WATCHED_IS_READ - 86_400), HowFarTheyGot::finished()),
            APlayTheyWatched::of('Tears of Steel', Medium::Film, Instant::atEpochSeconds(WHEN_WHAT_THEY_WATCHED_IS_READ - 86_400), HowFarTheyGot::unknown()),
        ),
        rehearsed: false,
    );
}

function aHistoryThatIs(HowTheirHistoryIsKept $kept): WhatTheyWatched
{
    return WhatTheyWatched::answered($kept, WhenItSays::unsaid(), ThePlaysTheyWatched::these(), rehearsed: false);
}

function whatYouWatchedOpened(AStackThatKeepsWhatTheyWatched $keeping, bool $signedIn = true, ?AStackThatOffers $offering = null): WhatYouWatched
{
    $stack = theStackAMemberWatchedOn();
    $keychain = AKeychainInMemory::working();

    if ($signedIn) {
        $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::member('robin'));
    }

    $screen = new WhatYouWatched(
        $keeping,
        $keychain,
        AroundThePhone::holding(StacksInMemory::holding($stack), storage: $keychain, offering: $offering),
        new AppsSettingsThatOpen(),
        FrozenClock::at(Instant::atEpochSeconds(WHEN_WHAT_THEY_WATCHED_IS_READ)),
        AnAppSayingItIsInUse::over(),
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

it('is served at its own path', function (): void {
    expect(data_get(NativeRouter::resolve(str_replace('{stack}', theStackAMemberWatchedOn()->id()->stored(), AStacksScreen::Watched->value)), 'class'))->toBe(WhatYouWatched::class);
});

it('asks for the member signed in, and shows each play in plain words: what, when and how far through', function (): void {
    $keeping = AStackThatKeepsWhatTheyWatched::with(whatRobinWatched());
    $said = WhatTheDeviceWouldDraw::by(whatYouWatchedOpened($keeping))->said();

    expect($keeping->asked())->toBe(['watched as robin'])
        ->and($said)->toContain(aWatchedLine('household.watched.begins', ['when' => trans_choice('health.ago.days', 2)]))
        ->and($said)->toContain('Spring Tide')
        ->and($said)->toContain(aWatchedLine('household.watched.season_and_episode', ['season' => '2', 'episode' => '5', 'title' => 'The Long Night']))
        ->and($said)->toContain(aWatchedLine('household.watched.episode', ['episode' => '3', 'title' => 'Stray']))
        ->and($said)->toContain(aWatchedLine('household.watched.unnumbered', ['title' => 'Pilot']))
        ->and($said)->toContain(aWatchedLine('household.watched.started', ['when' => trans_choice('health.ago.hours', 1)]))
        ->and($said)->toContain(aWatchedLine('household.watched.got.partly', ['percent' => '40']))
        ->and($said)->toContain('Sintel')
        ->and($said)->toContain(aWatchedLine('household.watched.got.finished'))
        ->and($said)->toContain('Tears of Steel')
        ->and($said)->toContain(aWatchedLine('household.watched.got.unknown'));
});

it('says a member who has watched nothing has nothing yet, and says nothing of where a history with no beginning begins', function (): void {
    $said = WhatTheDeviceWouldDraw::by(whatYouWatchedOpened(AStackThatKeepsWhatTheyWatched::with(aHistoryThatIs(HowTheirHistoryIsKept::Kept))))->said();

    expect($said)->toContain(aWatchedLine('household.watched.nothing_yet'))
        ->and($said)->not->toContain(aWatchedLine('household.watched.begins', ['when' => '']));
});

it('offers hiding it, hides it, and offers showing it again', function (): void {
    $keeping = AStackThatKeepsWhatTheyWatched::with(whatRobinWatched())->acting(aHistoryThatIs(HowTheirHistoryIsKept::Hidden));
    $screen = whatYouWatchedOpened($keeping);
    $before = WhatTheDeviceWouldDraw::by($screen);
    $screen->hide();
    $after = WhatTheDeviceWouldDraw::by($screen);

    expect($before->offers())->toContain(aWatchedLine('household.watched.hide'))
        ->and($before->said())->toContain(aWatchedLine('household.watched.hiding_says'))
        ->and($keeping->asked())->toBe(['watched as robin', 'hide'])
        ->and($after->said())->toContain(aWatchedLine('household.watched.hidden'), aWatchedLine('household.watched.hidden_says'))
        ->and($after->said())->not->toContain('Sintel')
        ->and($after->offers())->toContain(aWatchedLine('household.watched.show_again'))
        ->and($after->offers())->not->toContain(aWatchedLine('household.watched.hide'));
});

it('shows it again, as the stack answered', function (): void {
    $keeping = AStackThatKeepsWhatTheyWatched::with(aHistoryThatIs(HowTheirHistoryIsKept::Hidden))->acting(whatRobinWatched());
    $screen = whatYouWatchedOpened($keeping);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->showAgain();

    expect($keeping->asked())->toBe(['watched as robin', 'show again'])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain('Sintel');
});

it('offers neither hiding nor showing again where the house does not offer it', function (): void {
    $withheld = AStackThatOffers::onTheStack(theStackAMemberWatchedOn()->id(), WhetherItIsOffered::Offered, [HidingWhatTheyWatched::Hide->value => WhetherItIsOffered::NotSetUp]);
    $kept = WhatTheDeviceWouldDraw::by(whatYouWatchedOpened(AStackThatKeepsWhatTheyWatched::with(whatRobinWatched()), offering: $withheld));
    $hidden = WhatTheDeviceWouldDraw::by(whatYouWatchedOpened(AStackThatKeepsWhatTheyWatched::with(aHistoryThatIs(HowTheirHistoryIsKept::Hidden)), offering: $withheld));

    expect($kept->offers())->not->toContain(aWatchedLine('household.watched.hide'))
        ->and($hidden->offers())->not->toContain(aWatchedLine('household.watched.show_again'));
});

it('tells the member in plain words where the house keeps no viewing history, and offers nothing to hide', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(whatYouWatchedOpened(AStackThatKeepsWhatTheyWatched::with(aHistoryThatIs(HowTheirHistoryIsKept::Off))));

    expect($drawn->said())->toContain(aWatchedLine('household.watched.off'), aWatchedLine('household.watched.off_says'))
        ->and($drawn->offers())->not->toContain(aWatchedLine('household.watched.hide'))
        ->and($drawn->offers())->not->toContain(aWatchedLine('household.watched.show_again'));
});

it('says how the history is kept is a word this app has no word for, and offers nothing to hide or show', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(whatYouWatchedOpened(AStackThatKeepsWhatTheyWatched::with(aHistoryThatIs(HowTheirHistoryIsKept::Something))));

    expect($drawn->said())->toContain(aWatchedLine(TheWordsForSomethingElse::SAID))
        ->and($drawn->said())->not->toContain(aWatchedLine('household.watched.off'))
        ->and($drawn->offers())->not->toContain(aWatchedLine('household.watched.hide'))
        ->and($drawn->offers())->not->toContain(aWatchedLine('household.watched.show_again'));
});

it('says what stood in the way, in the household\'s words, where the stack could not be asked', function (): void {
    $refused = WhatTheDeviceWouldDraw::by(whatYouWatchedOpened(AStackThatKeepsWhatTheyWatched::met(Obstacle::of(KindOfObstacle::LocalNetworkIsNotPermitted))));
    $offline = WhatTheDeviceWouldDraw::by(whatYouWatchedOpened(AStackThatKeepsWhatTheyWatched::met(Obstacle::of(KindOfObstacle::DeviceHasNoNetwork))));

    expect($refused->offers())->toContain(aWatchedLine('household.ask_again'), aWatchedLine('connection.open_settings'))
        ->and($offline->offers())->toContain(aWatchedLine('household.ask_again'))
        ->and($offline->offers())->not->toContain(aWatchedLine('connection.open_settings'));
});

it('offers signing in again where the stack refused the session', function (): void {
    $screen = whatYouWatchedOpened(AStackThatKeepsWhatTheyWatched::met(Obstacle::of(KindOfObstacle::CredentialWasRefused)));
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($screen->answer()->isSignedIn)->toBeFalse()
        ->and($screen->answer()->cameBack())->toBeFalse()
        ->and($drawn->said())->toContain(aWatchedLine('household.signed_out'))
        ->and($drawn->offers())->toContain(aWatchedLine('connection.sign_in'));
});

it('asks nothing and offers signing in where this device holds no session', function (): void {
    $keeping = AStackThatKeepsWhatTheyWatched::with(whatRobinWatched());
    $drawn = WhatTheDeviceWouldDraw::by(whatYouWatchedOpened($keeping, signedIn: false));

    expect($keeping->asked())->toBe([])
        ->and($drawn->said())->toContain(aWatchedLine('household.signed_out'))
        ->and($drawn->offers())->toContain(aWatchedLine('connection.sign_in'));
});

it('asks once a frame, and again when asked again', function (): void {
    $keeping = AStackThatKeepsWhatTheyWatched::with(whatRobinWatched());
    $screen = whatYouWatchedOpened($keeping);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->answer();

    expect($keeping->asked())->toBe(['watched as robin']);

    $screen->again();
    WhatTheDeviceWouldDraw::by($screen);

    expect($keeping->asked())->toBe(['watched as robin', 'watched as robin']);
});
