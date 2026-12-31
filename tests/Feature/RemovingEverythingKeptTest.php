<?php

declare(strict_types=1);

use Modules\Kernel\Api\AJobOnTheMachine;
use Modules\Kernel\Api\APathLeft;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\AServicesOwnFiles;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SomethingKept;
use Modules\Kernel\Api\TheBackupsThatStay;
use Modules\Kernel\Api\TheCopies;
use Modules\Kernel\Api\TheForgetting;
use Modules\Kernel\Api\TheJobsOnTheMachine;
use Modules\Kernel\Api\ThePlacesGone;
use Modules\Kernel\Api\TheRoots;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatForgettingTakes;
use Modules\Kernel\Api\WhatIsBeside;
use Modules\Kernel\Api\WhatIsKept;
use Modules\Kernel\Api\WhatStillRuns;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhatThisMachineKeeps;
use Modules\Kernel\Api\WhereForgettingGot;
use Modules\Kernel\Api\WhereThingsAreKept;
use Modules\Kernel\Api\WhetherItHoldsASecret;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\WhatThisMachineKeepsHere;
use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatForgets;
use Tests\Support\Fakes\AStackThatListsItsCopies;
use Tests\Support\Fakes\AStackThatSaysWhatItKeeps;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\TheHealthScreenOfTheLoft;
use Tests\Support\WhatTheDeviceWouldDraw;

function whatWouldGoFromTheLoft(): WhatThisMachineKeeps
{
    return WhatThisMachineKeeps::of(
        TheRoots::of(WhereThingsAreKept::at('/srv/lemonfiber', 'Everything the stack writes')),
        WhatIsKept::of(SomethingKept::kept('The VPN credentials', '/srv/lemonfiber/secrets/vpn', 'So the tunnel can be raised', WhetherItHoldsASecret::said(secret: true))),
        WhatIsBeside::of(),
    );
}

/**
 * @param WhatBecameOfTheWork<TheForgetting>|null $removed
 */
function aStackThatListsThenRemoves(?WhatBecameOfTheWork $removed = null): AStackThatForgets
{
    return AStackThatForgets::answering(
        WhatBecameOfTheWork::answered(TheForgetting::said(whatWouldGoFromTheLoft(), WhereForgettingGot::unconfirmed())),
        $removed ?? WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::CredentialWasRefused)),
    );
}

function theScreenThatForgets(AStackThatForgets $forgetting, ?AKeychainInMemory $keychain = null): WhatThisMachineKeepsHere
{
    $stack = TheHealthScreenOfTheLoft::theStackBeingLookedAt();
    $keychain ??= AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());

    $screen = new WhatThisMachineKeepsHere(
        AStackThatSaysWhatItKeeps::with(whatWouldGoFromTheLoft()),
        AStackThatListsItsCopies::with(TheCopies::named()),
        $forgetting,
        $keychain,
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        AJobThatSays::nothing(),
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

function theListShownToForget(AStackThatForgets $forgetting, ?AKeychainInMemory $keychain = null): WhatThisMachineKeepsHere
{
    $screen = theScreenThatForgets($forgetting, $keychain);
    $screen->whatWouldGo();
    $screen->whileItRuns();
    WhatTheDeviceWouldDraw::by($screen);

    return $screen;
}

it('says what is not touched and that this app\'s session ends, before anything is asked', function (): void {
    $forgetting = aStackThatListsThenRemoves();
    $drawn = WhatTheDeviceWouldDraw::by(theScreenThatForgets($forgetting));

    expect($drawn->said())->toContain(__('stacks.forget.title'), __('stacks.forget.untouched'), __('stacks.forget.ends_this_session'))
        ->and($drawn->offers())->toContain(__('stacks.forget.what_would_go'))
        ->and($drawn->offers())->not->toContain(__('stacks.forget.forget_it'))
        ->and($forgetting->askedWhatWouldGo())->toBe(0);
});

it('asks what would go, follows the work, and draws the stack\'s list with the yes beneath it', function (): void {
    $forgetting = aStackThatListsThenRemoves();
    $screen = theScreenThatForgets($forgetting);
    $screen->whatWouldGo();

    expect($screen->awaitsAnOutcome())->toBeTrue();

    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($screen->awaitsAnOutcome())->toBeFalse()
        ->and($drawn->said())->toContain(__('stacks.forget.would_go'), 'Everything the stack writes', '/srv/lemonfiber', 'The VPN credentials', __('stacks.forget.untouched'), __('stacks.forget.ends_this_session'))
        ->and($drawn->offers())->toContain(__('stacks.forget.forget_it'))
        ->and($forgetting->agreed())->toBe([]);
});

it('sends the yes against the list shown, and says the way in went where the answer cannot be read after it', function (): void {
    $keychain = AKeychainInMemory::working();
    $forgetting = aStackThatListsThenRemoves();
    $screen = theListShownToForget($forgetting, $keychain);
    $screen->forgetEverything();

    expect($forgetting->agreed())->toHaveCount(1)
        ->and($forgetting->agreed()[0]->shown()->listed())->toEqual(whatWouldGoFromTheLoft());

    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(__('stacks.forget.way_in_went'))
        ->and($drawn->said())->not->toContain(__(KindOfObstacle::CredentialWasRefused->said()))
        ->and($drawn->offers())->not->toContain(__('stacks.forget.forget_it'))
        ->and($drawn->offers())->not->toContain(__('stacks.forget.what_would_go'))
        ->and($keychain->isHolding(TheHealthScreenOfTheLoft::theStackBeingLookedAt()->id()))->toBeFalse();
});

it('offers no yes where the list the stack answered with is not one waiting on a yes', function (): void {
    $forgetting = AStackThatForgets::answering(
        WhatBecameOfTheWork::answered(TheForgetting::said(whatWouldGoFromTheLoft(), WhereForgettingGot::notAsked())),
        WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::CredentialWasRefused)),
    );
    $screen = theListShownToForget($forgetting);

    expect($screen->shownToForget)->toBeNull()
        ->and(WhatTheDeviceWouldDraw::by($screen)->offers())->not->toContain(__('stacks.forget.forget_it'));
});

it('sends no yes without the list on the screen', function (): void {
    $forgetting = aStackThatListsThenRemoves();
    theScreenThatForgets($forgetting)->forgetEverything();

    $notAListing = AStackThatForgets::answering(WhatBecameOfTheWork::answered(TheForgetting::said(whatWouldGoFromTheLoft(), WhereForgettingGot::notAsked())), WhatBecameOfTheWork::noOutcome());
    $screen = theListShownToForget($notAListing);
    $screen->forgetEverything();

    expect($forgetting->agreed())->toBe([])
        ->and($notAListing->agreed())->toBe([])
        ->and(WhatTheDeviceWouldDraw::by($screen)->offers())->not->toContain(__('stacks.forget.forget_it'));
});

it('draws what went and what was left, where the stack could still say', function (): void {
    $done = WhatBecameOfTheWork::answered(TheForgetting::said(whatWouldGoFromTheLoft(), WhereForgettingGot::done(ThePlacesGone::of('/home/op/.config/lemonfiber'), APathLeft::at('/home/op/.local/share/lemonfiber', 'permission denied'))));
    $screen = theListShownToForget(aStackThatListsThenRemoves($done));
    $screen->forgetEverything();
    $screen->whileItRuns();

    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->not->toContain(__('stacks.forget.done'))->and($drawn)->toContain(
        __('stacks.forget.done_in_part'),
        '/home/op/.config/lemonfiber',
        __('stacks.forget.left', ['where' => '/home/op/.local/share/lemonfiber']),
        'permission denied',
    );
});

it('says the session ended where it went while what would go was asked', function (): void {
    $keychain = AKeychainInMemory::working();
    $screen = theScreenThatForgets(aStackThatListsThenRemoves(), $keychain);
    $screen->whatWouldGo();
    $keychain->forget(TheHealthScreenOfTheLoft::theStackBeingLookedAt()->id());
    $screen->whileItRuns();

    expect($screen->howForgettingIsGoing()->stands->went->isSignedIn)->toBeFalse()
        ->and($screen->awaitsAnOutcome())->toBeFalse();
});

it('draws a refusal in the stack\'s own words, an outcome the stack no longer has, and what stood in the way before a yes', function (): void {
    $why = ARefusalInItsWords::said('this run cannot say where lemonfiber keeps its own files', '', WhatTheRefusalNamed::nothing(), Remedy::of('Run this as the account that installed lemonfiber'));
    $refused = theListShownToForget(AStackThatForgets::answering(WhatBecameOfTheWork::refused($why), WhatBecameOfTheWork::noOutcome()));
    $ended = theListShownToForget(AStackThatForgets::answering(WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome()));
    $met = theScreenThatForgets(AStackThatForgets::sayingAtOnce(WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))));
    $met->whatWouldGo();

    expect(WhatTheDeviceWouldDraw::by($refused)->said())->toContain(__('stacks.forget.refused'), 'this run cannot say where lemonfiber keeps its own files')
        ->and(WhatTheDeviceWouldDraw::by($ended)->said())->toContain(__('stacks.forget.no_outcome'))
        ->and(WhatTheDeviceWouldDraw::by($met)->said())->toContain(__(KindOfObstacle::StackDidNotAnswer->said()));
});

it('says a removal the stack names in a word this app has no word for, beside what it keeps, and withholds the yes it would decide', function (): void {
    $forgetting = AStackThatForgets::answering(
        WhatBecameOfTheWork::answered(TheForgetting::said(whatWouldGoFromTheLoft(), WhereForgettingGot::something())),
        WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::CredentialWasRefused)),
    );
    $screen = theListShownToForget($forgetting);
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->forgetEverything();

    expect($drawn->said())->toContain(__('words.something_else'), __('words.update_to_do_it'), 'Everything the stack writes', 'The VPN credentials')
        ->and($drawn->said())->not->toContain(__('stacks.forget.would_go'))
        ->and($drawn->offers())->not->toContain(__('stacks.forget.forget_it'))
        ->and($screen->shownToForget)->toBeNull()
        ->and($forgetting->agreed())->toBe([]);
});

/** The screen with the loft's list on it, where removing all of it takes this. */
function theListShownTaking(WhatForgettingTakes $takes): WhatThisMachineKeepsHere
{
    return theListShownToForget(AStackThatForgets::answering(
        WhatBecameOfTheWork::answered(TheForgetting::said(whatWouldGoFromTheLoft()->whereForgetting($takes), WhereForgettingGot::unconfirmed())),
        WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::CredentialWasRefused)),
    ));
}

it('names each service whose files go, the backups where they are all that is left, and in the stack\'s words that no backup is made, before the yes', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(theListShownTaking(WhatForgettingTakes::said(
        'A removal makes no backup. Move one elsewhere first.',
        WhatStillRuns::these(Services::none()),
        TheBackupsThatStay::at('/srv/lemonfiber/backups', 1, 1_073_741_824, '', 'rm -r /srv/lemonfiber/backups'),
        AServicesOwnFiles::of(ServiceId::called('sonarr'), '/srv/lemonfiber/config/sonarr', '/srv/lemonfiber/data/sonarr'),
    )));

    expect($drawn->said())->toContain('sonarr', '/srv/lemonfiber/config/sonarr', '/srv/lemonfiber/data/sonarr', 'A removal makes no backup. Move one elsewhere first.', __('stacks.forget.only_backups'), '/srv/lemonfiber/backups', __('stacks.forget.nothing_runs'))
        ->and($drawn->offers())->toContain(__('stacks.forget.forget_it'));
});

it('names each service that still runs and withholds the yes until the stack was asked again, however it is sent', function (): void {
    $screen = theListShownTaking(WhatForgettingTakes::said('A removal makes no backup.', WhatStillRuns::these(Services::these(ServiceId::called('gluetun'))), TheBackupsThatStay::none()));
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->forgetEverything();

    expect($drawn->said())->toContain(__('stacks.forget.still_runs'), 'gluetun', __('stacks.forget.no_services'))
        ->and($drawn->offers())->not->toContain(__('stacks.forget.forget_it'))
        ->and($drawn->offers())->toContain(__('stacks.forget.what_would_go'))
        ->and($screen->forgettingAgreed)->toBeFalse();
});

it('says the stack cannot tell what runs, and still offers the yes', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(theListShownTaking(WhatForgettingTakes::said('A removal makes no backup.', WhatStillRuns::untold(), TheBackupsThatStay::none())));

    expect($drawn->said())->toContain(__('stacks.forget.running_untold'))
        ->and($drawn->said())->not->toContain(__('stacks.forget.nothing_runs'))
        ->and($drawn->said())->not->toContain(__('stacks.forget.only_backups'))
        ->and($drawn->offers())->toContain(__('stacks.forget.forget_it'));
});

it('names each job on the machine that goes and why one stays, that there are none, or that they could not be read', function (TheJobsOnTheMachine $jobs, array $said): void {
    $takes = WhatForgettingTakes::said('A removal makes no backup.', WhatStillRuns::these(Services::none()), TheBackupsThatStay::none())->takingOff($jobs);

    expect(WhatTheDeviceWouldDraw::by(theListShownTaking($takes))->said())->toContain(...$said);
})->with([
    'two' => [TheJobsOnTheMachine::these(AJobOnTheMachine::said('boot', 'Starts the stack', ''), AJobOnTheMachine::said('boot-2', 'Starts the other', 'It is in /srv/other')), fn(): array => [__('stacks.forget.jobs'), 'Starts the stack', 'boot', 'Starts the other', 'It is in /srv/other']],
    'none' => [TheJobsOnTheMachine::these(), fn(): array => [__('stacks.forget.no_jobs')]],
    'not read' => [TheJobsOnTheMachine::unread(), fn(): array => [__('stacks.forget.jobs_unread')]],
]);

it('names each job that stayed after everything kept was removed, that they could not be read, and nothing where none stayed', function (TheJobsOnTheMachine $jobs, string $headed, array $said, array $notSaid): void {
    $listed = whatWouldGoFromTheLoft()->whereForgetting(WhatForgettingTakes::said('A removal makes no backup.', WhatStillRuns::these(Services::none()), TheBackupsThatStay::none())->takingOff($jobs));
    $screen = theListShownToForget(aStackThatListsThenRemoves(WhatBecameOfTheWork::answered(TheForgetting::said($listed, WhereForgettingGot::done(ThePlacesGone::of('/home/op/.config/lemonfiber'))))));
    $screen->forgetEverything();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->toContain(__($headed), ...$said)
        ->and(array_values(array_filter($drawn, static fn(string $line): bool => in_array($line, $notSaid, strict: true))))->toBe([]);
})->with([
    'one stayed' => [TheJobsOnTheMachine::these(AJobOnTheMachine::said('boot', 'Starts the stack', ''), AJobOnTheMachine::said('boot-2', 'Starts the other', 'It is in /srv/other')), 'stacks.forget.done', fn(): array => [__('stacks.forget.jobs_stayed'), 'Starts the other', 'It is in /srv/other'], fn(): array => ['Starts the stack']],
    'none stayed' => [TheJobsOnTheMachine::these(AJobOnTheMachine::said('boot', 'Starts the stack', '')), 'stacks.forget.done', fn(): array => [], fn(): array => [__('stacks.forget.jobs_stayed'), __('stacks.forget.jobs_unread'), 'Starts the stack']],
    'not read' => [TheJobsOnTheMachine::unread(), 'stacks.forget.done', fn(): array => [__('stacks.forget.jobs_unread')], fn(): array => [__('stacks.forget.jobs_stayed')]],
]);

/** What the stack refuses the yes with where Docker does not answer. */
function dockerDoesNotAnswer(): ARefusalInItsWords
{
    return ARefusalInItsWords::said(
        'Docker does not answer, so lemonfiber cannot tell whether a service still runs',
        'Nothing was removed. What goes is lost for good.',
        WhatTheRefusalNamed::nothing(),
        Remedy::pointing('Start Docker, then ask for the removal again', 'lemonfiber forget --confirm'),
        Remedy::pointing('Or remove it all the same, which is an answer of its own', 'lemonfiber forget --unseen 1a2b3c4d'),
    );
}

/** A listing where the stack cannot tell what runs, which it calls this. */
function theLoftUnseen(string $listing = '1a2b3c4d'): WhatThisMachineKeeps
{
    return whatWouldGoFromTheLoft()->whereForgetting(WhatForgettingTakes::said('A removal makes no backup.', WhatStillRuns::untold($listing), TheBackupsThatStay::none()));
}

/** The screen once the ordinary yes was answered. */
function theOrdinaryYesCameTo(AStackThatForgets $forgetting): WhatThisMachineKeepsHere
{
    $screen = theListShownToForget($forgetting);
    $screen->forgetEverything();
    $screen->whileItRuns();
    WhatTheDeviceWouldDraw::by($screen);

    return $screen;
}

/**
 * A stack that lists the loft so, and says this of every yes.
 *
 * @param WhatBecameOfTheWork<TheForgetting> $said
 */
function aStackListingUnseen(WhatBecameOfTheWork $said, string $listing = '1a2b3c4d'): AStackThatForgets
{
    return AStackThatForgets::answering(WhatBecameOfTheWork::answered(TheForgetting::said(theLoftUnseen($listing), WhereForgettingGot::unconfirmed())), $said);
}

it('asks for going on without knowing what runs only after the stack refused the yes, as a question of its own beside asking again', function (): void {
    $forgetting = aStackListingUnseen(WhatBecameOfTheWork::refused(dockerDoesNotAnswer()->unlessAgreedApart()));
    $before = WhatTheDeviceWouldDraw::by(theListShownToForget($forgetting));
    $screen = theOrdinaryYesCameTo($forgetting);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($before->offers())->not->toContain(__('stacks.forget.forget_unseen'))
        ->and($drawn->said())->toContain(__('stacks.forget.refused'), 'Docker does not answer, so lemonfiber cannot tell whether a service still runs', 'Nothing was removed. What goes is lost for good.', 'lemonfiber forget --confirm', 'lemonfiber forget --unseen 1a2b3c4d', __('stacks.forget.unseen'), __('stacks.forget.unseen_costs'))
        ->and($drawn->offers())->toContain(__('stacks.forget.forget_unseen'), __('stacks.forget.what_would_go'))
        ->and($drawn->offers())->not->toContain(__('stacks.forget.forget_it'));

    $screen->whatWouldGo();
    $screen->forgetUnseen();

    expect($forgetting->agreed())->toHaveCount(1)
        ->and($forgetting->agreed()[0]->listingUnseen())->toBe('');
});

it('sends the second yes with the name of the listing shown, and says services may still be there once the way in went', function (): void {
    $answers = [WhatBecameOfTheWork::refused(dockerDoesNotAnswer()->unlessAgreedApart()), WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::CredentialWasRefused))];
    $forgetting = AStackThatForgets::answeringEachYes(WhatBecameOfTheWork::answered(TheForgetting::said(theLoftUnseen(), WhereForgettingGot::unconfirmed())), ...$answers);
    $screen = theOrdinaryYesCameTo($forgetting);
    $screen->forgetUnseen();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($forgetting->agreed())->toHaveCount(2)
        ->and($forgetting->agreed()[1]->listingUnseen())->toBe('1a2b3c4d')
        ->and($drawn->said())->toContain(__('stacks.forget.way_in_went'), __('stacks.forget.may_still_run'))
        ->and($drawn->offers())->not->toContain(__('stacks.forget.forget_unseen'));
});

it('says services may still be there where the stack could still say what went, and not where it knew that none ran', function (WhatThisMachineKeeps $listed, bool $said): void {
    $screen = theOrdinaryYesCameTo(aStackListingUnseen(WhatBecameOfTheWork::answered(TheForgetting::said($listed, WhereForgettingGot::done(ThePlacesGone::of('/home/op/.config/lemonfiber'))))));

    expect(in_array(__('stacks.forget.may_still_run'), WhatTheDeviceWouldDraw::by($screen)->said(), strict: true))->toBe($said);
})->with([
    'it could not tell' => [fn(): WhatThisMachineKeeps => theLoftUnseen(), true],
    'none ran' => [fn(): WhatThisMachineKeeps => whatWouldGoFromTheLoft()->whereForgetting(WhatForgettingTakes::said('A removal makes no backup.', WhatStillRuns::these(Services::none()), TheBackupsThatStay::none())), false],
]);

it('asks for nothing more than another look where the refusal takes no yes of its own, or the listing had no name', function (WhatBecameOfTheWork $refused, string $listing): void {
    $screen = theOrdinaryYesCameTo(aStackListingUnseen($refused, $listing));
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->forgetUnseen();

    expect($screen->shownUnseen)->toBeNull()
        ->and($screen->awaitsAnOutcome())->toBeFalse()
        ->and($drawn->offers())->not->toContain(__('stacks.forget.forget_unseen'))
        ->and($drawn->offers())->toContain(__('stacks.forget.what_would_go'));
})->with([
    'another refusal' => [fn(): WhatBecameOfTheWork => WhatBecameOfTheWork::refused(dockerDoesNotAnswer()), '1a2b3c4d'],
    'a listing with no name' => [fn(): WhatBecameOfTheWork => WhatBecameOfTheWork::refused(dockerDoesNotAnswer()->unlessAgreedApart()), ''],
]);
