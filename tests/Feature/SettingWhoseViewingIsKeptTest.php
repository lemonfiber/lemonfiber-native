<?php

declare(strict_types=1);

use Bootstrap\Composition\NativePHP\OutOfTheOperatorsScreens;
use Modules\Household\Internal\Screens\WhatYouCanWatch;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\ASetting;
use Modules\Kernel\Api\ASettingChange;
use Modules\Kernel\Api\ASettingValue;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\ThePlaybackSettings;
use Modules\Kernel\Api\TheSecretsRead;
use Modules\Kernel\Api\TheServicesReadingIt;
use Modules\Kernel\Api\TheServicesSettings;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheSettingAsChanged;
use Modules\Kernel\Api\TheSettingsRead;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheChangeReaches;
use Modules\Kernel\Api\WhatTheSettingRunDid;
use Modules\Kernel\Api\WhatWasFoundOfTheSettings;
use Modules\Kernel\Api\Whose;
use Modules\Kernel\Api\WhoseASettingIs;
use Modules\Operator\Internal\Screens\WhoseViewingIsKept;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeRouter;
use Tests\Support\AProblemSent;
use Tests\Support\AroundThePhone;
use Tests\Support\ASettingChangeAsReported;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatTakesASecret;
use Tests\Support\Fakes\AStackThatTunesItsSettings;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

/** The machine whose viewing is kept. */
function theStackWhoseViewingIsKept(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('v', Nonce::SHORTEST))),
        StackName::of('The attic'),
        Address::of('https://192.168.1.47:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

function aCoreSettingOfThePlayback(string $name, ASettingValue $value): ASetting
{
    return ASetting::read($name, WhoseASettingIs::theCores(), TheServicesReadingIt::these(), $value);
}

/** What the stack lists: members' history set off, the days kept at the stack's default, and one other core setting. */
function whatTheStackKeepsOfViewing(string $memberHistory = 'false'): TheServicesSettings
{
    return TheServicesSettings::of(
        TheSettingsRead::these(
            aCoreSettingOfThePlayback('LEMONFIBER_DASHBOARD_SEARCH', ASettingValue::value('https://search.example.org/?q=')),
            aCoreSettingOfThePlayback(ThePlaybackSettings::MemberHistory->value, ASettingValue::value($memberHistory)),
            aCoreSettingOfThePlayback(ThePlaybackSettings::KeepDays->value, ASettingValue::nothing())->defaultingTo(ASettingValue::value('365')),
        ),
        TheSecretsRead::these(),
    );
}

function aChangeToTheDaysKept(WhatTheSettingRunDid $did): TheSettingAsChanged
{
    return TheSettingAsChanged::said(
        ASettingChangeAsReported::moves(ASettingChange::toHold(ThePlaybackSettings::KeepDays->value, '90'), ASettingValue::nothing()),
        WhatTheChangeReaches::said(Services::none(), Services::none(), Services::none(), TheServicesWaiting::none(), ''),
        $did,
        AnOffer::named('settings-set:LEMONFIBER_PLAYBACK_KEEP_DAYS:1'),
        whatTheStackKeepsOfViewing(),
    );
}

function aStackThatKeepsViewing(): AStackThatTunesItsSettings
{
    return AStackThatTunesItsSettings::answering(
        whatTheStackKeepsOfViewing(),
        WhatBecameOfTheWork::answered(aChangeToTheDaysKept(WhatTheSettingRunDid::Rehearsed)),
        WhatBecameOfTheWork::answered(aChangeToTheDaysKept(WhatTheSettingRunDid::Applied)),
    );
}

function whoseViewingIsKeptOpened(AStackThatTunesItsSettings $tuning, bool $signedIn = true): WhoseViewingIsKept
{
    $stack = theStackWhoseViewingIsKept();
    $keychain = AKeychainInMemory::working();

    if ($signedIn) {
        $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    }

    $screen = new WhoseViewingIsKept($tuning, $keychain, AStackThatTakesASecret::neverAsked(), AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), AJobThatSays::nothing());
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

it('is served at its own path', function (): void {
    expect(data_get(NativeRouter::resolve(str_replace('{stack}', theStackWhoseViewingIsKept()->id()->stored(), AStacksScreen::PlaybackSettings->value)), 'class'))->toBe(WhoseViewingIsKept::class);
});

it('draws the two settings, says what they decide and that turning viewing history off forgets it for good, and draws no other', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(whoseViewingIsKeptOpened(aStackThatKeepsViewing()))->said();

    expect($drawn)->toContain(
        __('playback.settings.title'),
        __('playback.settings.member_history'),
        __('playback.settings.while_off'),
        ThePlaybackSettings::MemberHistory->value,
        ThePlaybackSettings::KeepDays->value,
        __('plugins.settings.set_by_you'),
        'false',
        __('plugins.settings.default_is', ['default' => '365']),
    )->and($drawn)->not->toContain('LEMONFIBER_DASHBOARD_SEARCH')
        ->and($drawn)->not->toContain('https://search.example.org/?q=')
        ->and($drawn)->not->toContain(__('stacks.copy.settings.of'));
});

it('keeps a member\'s session from the screen, and builds the member\'s Home in its place', function (): void {
    $keychain = AKeychainInMemory::working();
    $keychain->keep(theStackWhoseViewingIsKept()->id(), Session::of('a-session-not-a-secret'), Whose::member('robin'));
    $built = '';
    $guard = new OutOfTheOperatorsScreens($keychain, ['stack' => theStackWhoseViewingIsKept()->id()->stored()], static function (string $class) use (&$built): string {
        $built = $class;

        return $class;
    });

    $guard->screen(WhoseViewingIsKept::class);

    expect($built)->toBe(WhatYouCanWatch::class);
});

it('says a stack that lists neither setting does not have them', function (): void {
    $tuning = AStackThatTunesItsSettings::answering(TheServicesSettings::of(TheSettingsRead::these(), TheSecretsRead::these()), WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome());

    expect(WhatTheDeviceWouldDraw::by(whoseViewingIsKeptOpened($tuning))->said())->toContain(__('playback.settings.none'));
});

it('changes either of the two, rehearsed and then written, and opens no other setting', function (): void {
    $tuning = aStackThatKeepsViewing();
    $screen = whoseViewingIsKeptOpened($tuning);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->change('LEMONFIBER_DASHBOARD_SEARCH');

    expect($screen->changing)->toBeNull();

    $screen->change(ThePlaybackSettings::KeepDays->value);
    $screen->typed = '90';
    $screen->rehearse();
    $screen->whileItRuns();
    $screen->agree();
    $screen->whileItRuns();

    expect(array_map(ASettingChangeAsReported::said(...), $tuning->rehearsed()))->toBe(['settings-set LEMONFIBER_PLAYBACK_KEEP_DAYS=90'])
        ->and($tuning->carriedOut())->toHaveCount(1);
});

it('reads the settings once, and afresh when asked again', function (): void {
    $tuning = aStackThatKeepsViewing();
    $screen = whoseViewingIsKeptOpened($tuning);
    WhatTheDeviceWouldDraw::by($screen);
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);
    $once = $tuning->askings();
    $screen->again();
    WhatTheDeviceWouldDraw::by($screen);

    expect($once)->toBe(1)
        ->and($tuning->askings())->toBe(2);
});

it('says what stood in the way of reading the settings, and asks nothing without a session', function (): void {
    $refused = AStackThatTunesItsSettings::sayingAtOnce(WhatWasFoundOfTheSettings::met(Obstacle::of(KindOfObstacle::DeviceHasNoNetwork)), WhatBecameOfTheWork::noOutcome());
    $unasked = aStackThatKeepsViewing();
    WhatTheDeviceWouldDraw::by(whoseViewingIsKeptOpened($unasked, signedIn: false));

    expect(WhatTheDeviceWouldDraw::by(whoseViewingIsKeptOpened($refused))->said())->toContain(__(Obstacle::of(KindOfObstacle::DeviceHasNoNetwork)->said()))
        ->and($unasked->askings())->toBe(0);
});

it('draws the stack\'s own words and every way out where a change stopped on a problem', function (): void {
    $refused = Obstacle::refusedSaying(AProblemSent::read('A folder was left behind at the mount point'));
    $tuning = AStackThatTunesItsSettings::answering(whatTheStackKeepsOfViewing(), WhatBecameOfTheWork::met($refused), WhatBecameOfTheWork::met($refused));
    $screen = whoseViewingIsKeptOpened($tuning);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->change(ThePlaybackSettings::KeepDays->value);
    $screen->typed = '90';
    $screen->rehearse();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->toContain(...AProblemSent::drawnAs('A folder was left behind at the mount point'))
        ->and($drawn)->not->toContain(__(KindOfObstacle::StackDidNotAnswer->said()));
});
