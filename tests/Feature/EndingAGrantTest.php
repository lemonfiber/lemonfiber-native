<?php

declare(strict_types=1);

use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\ACredentialHeld;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AGrantChange;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ChangingAGrant;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowPlayingWasRead;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Remarks;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheCredentialGrants;
use Modules\Kernel\Api\TheCredentialsHeld;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAGrantChangeCameTo;
use Modules\Kernel\Api\WhatAnEndLeaves;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheHouseholdIsPlaying;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhatTheStoreProtects;
use Modules\Kernel\Api\WhatUsesIt;
use Modules\Kernel\Api\WhatWasHeardFromAJob;
use Modules\Kernel\Api\WhereACredentialStands;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Kernel\Api\WhoMadeACredential;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\CredentialsFollowed;
use Modules\Operator\Internal\Listed;
use Modules\Operator\Internal\Screens\WhatItHoldsToLetThemIn;
use Modules\Operator\Internal\ViewModels\ACredentialAsShown;
use Tests\Support\AProblemSent;
use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatChangesGrants;
use Tests\Support\Fakes\AStackThatHoldsCredentials;
use Tests\Support\Fakes\AStackThatPlays;
use Tests\Support\Fakes\AStackThatReplacesItsCertificate;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;
use Tests\Support\YoursOnAPlugin;

/** When the grants here were approved. */
const WHEN_THE_GRANT_WAS_APPROVED = 1_761_321_600;

/** The agreement the stack's reading of ending the grant goes by. */
const THE_REVOKE_READ = 'credentials-revoke:tdarr:plex.token:3';

/** The agreement the stack's reading of giving the grant goes by. */
const THE_GIVING_READ = 'credentials-grant:tdarr:plex.token:3';

/** The command the stack names for replacing the token the plugin was handed. */
const THE_ROTATE_COMMAND = 'lemonfiber credentials --rotate plex.token';

function theMachineWhoseGrantIsEnded(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('h', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
}

function plexsTokenGrantedToTdarr(): ACredentialGrant
{
    return ACredentialGrant::of(APluginId::called('tdarr'), 'plex.token', ServiceId::called('plex'), 'library-scan', AMomentAsWritten::inSeconds((string) WHEN_THE_GRANT_WAS_APPROVED));
}

function plexsTokenWaitingForTdarr(): ACredentialGrant
{
    return ACredentialGrant::of(APluginId::called('tdarr'), 'plex.token', ServiceId::called('plex'), 'library-scan', AMomentAsWritten::inSeconds(''))
        ->askedBy(ServiceId::called('tdarr-node'))
        ->standing(WhetherAGrantCrosses::Waiting);
}

function whatEndingTheTokenLeaves(): WhatAnEndLeaves
{
    return WhatAnEndLeaves::said(held: true, rotate: THE_ROTATE_COMMAND);
}

/** The Plex token held and granted to Tdarr, and a grant of a credential the list does not hold. */
function thePasswordsWithTheirGrants(ACredentialGrant ...$grants): TheCredentialsHeld
{
    return TheCredentialsHeld::of(
        WhatTheStoreProtects::said('Plain files readable only by you', Remarks::of(), Remarks::of()),
        TheCredentialGrants::of(...$grants),
        ACredentialHeld::described('Plex token', 'plex.token', WhereACredentialStands::Active, WhoMadeACredential::Service, WhatUsesIt::of('plex'), ''),
    );
}

function theGrantingScreen(AStackThatChangesGrants $ending, ?TheCredentialsHeld $held = null, bool $signedIn = true, ?AJobThatSays $hearing = null, ?AKeychainInMemory $keychain = null, string $openedAt = ''): WhatItHoldsToLetThemIn
{
    $stack = theMachineWhoseGrantIsEnded();
    $keychain ??= AKeychainInMemory::working();

    if ($signedIn) {
        $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    }

    $screen = new WhatItHoldsToLetThemIn(
        AStackThatHoldsCredentials::holding($held ?? thePasswordsWithTheirGrants(plexsTokenGrantedToTdarr())),
        $ending,
        AStackThatReplacesItsCertificate::untouched(),
        AStackThatPlays::holdingOpen(HowPlayingWasRead::said(WhatTheHouseholdIsPlaying::these())),
        FrozenClock::at(Instant::atEpochSeconds(WHEN_THE_GRANT_WAS_APPROVED + 86_400)),
        $keychain,
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        $hearing ?? AJobThatSays::nothing(),
    );
    $screen->setParams($openedAt === '' ? ['stack' => $stack->id()->stored()] : ['stack' => $stack->id()->stored(), 'about' => $openedAt]);
    $screen->answer();

    return $screen;
}

/** What the stack answers a reading of ending the grant with. */
function theRevokeAsRead(): WhatAGrantChangeCameTo
{
    return WhatAGrantChangeCameTo::of(AGrantChange::read(ChangingAGrant::Revoke, THE_REVOKE_READ, plexsTokenGrantedToTdarr(), Services::these(ServiceId::called('tdarr'), ServiceId::called('tdarr-node')), whatEndingTheTokenLeaves()), thePasswordsWithTheirGrants(plexsTokenGrantedToTdarr()));
}

/** What the stack answers the grant ended with: the grant gone, and why its services did not restart. */
function theRevokeAsEnded(): WhatAGrantChangeCameTo
{
    return WhatAGrantChangeCameTo::of(AGrantChange::done(ChangingAGrant::Revoke, THE_REVOKE_READ, plexsTokenGrantedToTdarr(), Services::these(ServiceId::called('tdarr')), 'It was stopped', whatEndingTheTokenLeaves()), thePasswordsWithTheirGrants());
}

/** What the stack answers a reading of giving the waiting grant with. */
function theGivingAsRead(): WhatAGrantChangeCameTo
{
    return WhatAGrantChangeCameTo::of(AGrantChange::read(ChangingAGrant::Give, THE_GIVING_READ, plexsTokenWaitingForTdarr(), Services::these(ServiceId::called('tdarr-node')), WhatAnEndLeaves::nothing()), thePasswordsWithTheirGrants(plexsTokenWaitingForTdarr()));
}

/** What the stack answers the grant given with: the grant granted now. */
function theGivingAsDone(): WhatAGrantChangeCameTo
{
    return WhatAGrantChangeCameTo::of(AGrantChange::done(ChangingAGrant::Give, THE_GIVING_READ, plexsTokenGrantedToTdarr(), Services::these(ServiceId::called('tdarr-node')), '', WhatAnEndLeaves::nothing()), thePasswordsWithTheirGrants(plexsTokenGrantedToTdarr()));
}

/** @param array<string, string> $with */
function aLineAboutGrants(string $key, array $with = []): string
{
    $said = __($key, $with);

    return is_string($said) ? $said : '';
}

it('lists each grant beside the credential it crosses, and a grant of one the list does not hold apart, never dropped', function (): void {
    $elsewhere = ACredentialGrant::of(APluginId::called('bazarr'), 'jellyfin.key', ServiceId::called('jellyfin'), 'subtitles', AMomentAsWritten::inSeconds(''));
    $drawn = WhatTheDeviceWouldDraw::by(theGrantingScreen(AStackThatChangesGrants::untouched(), thePasswordsWithTheirGrants(plexsTokenGrantedToTdarr(), $elsewhere)));

    expect($drawn->said())->toContain(
        'Plex token',
        aLineAboutGrants('stacks.credentials.grants.granted', ['plugin' => 'tdarr', 'fills' => 'library-scan']),
        aLineAboutGrants('stacks.credentials.grants.elsewhere'),
        aLineAboutGrants('stacks.credentials.grants.of', ['credential' => 'jellyfin.key', 'whose' => 'jellyfin']),
        aLineAboutGrants('stacks.credentials.grants.granted', ['plugin' => 'bazarr', 'fills' => 'subtitles']),
    )->and(array_filter($drawn->said(), static fn(string $line): bool => str_starts_with($line, aLineAboutGrants('stacks.credentials.grants.approved', ['when' => '']))))->toHaveCount(1)
        ->and(array_count_values($drawn->offers())[aLineAboutGrants('stacks.credentials.grants.revoke')] ?? 0)->toBe(2);
});

it('reads what ending a grant would do first, labelled as nothing ended yet, with what restarts and what stays', function (): void {
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered(theRevokeAsRead()), WhatBecameOfTheWork::noOutcome());
    $screen = theGrantingScreen($ending);
    $screen->revoke(0);
    $running = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($running)->toContain(aLineAboutGrants('stacks.credentials.change.working'))
        ->and($ending->asked())->toBe(['read:credentials-revoke:tdarr:plex.token', sprintf('after:credentials-revoke:%s', AStackThatChangesGrants::THE_READING)])
        ->and($drawn->said())->toContain(
            aLineAboutGrants('stacks.credentials.revoke.reading'),
            aLineAboutGrants('stacks.credentials.change.grant', ['credential' => 'plex.token', 'whose' => 'plex', 'plugin' => 'tdarr', 'fills' => 'library-scan']),
            aLineAboutGrants('stacks.credentials.revoke.restarts', ['services' => Listed::these('tdarr', 'tdarr-node')]),
            aLineAboutGrants('stacks.credentials.revoke.stays', ['plugin' => 'tdarr', 'fills' => 'library-scan']),
            aLineAboutGrants('stacks.credentials.ended.held'),
            aLineAboutGrants('stacks.credentials.ended.rotate', ['command' => THE_ROTATE_COMMAND]),
        )
        ->and($drawn->said())->not->toContain(aLineAboutGrants('stacks.credentials.revoke.done'))
        ->and($drawn->offers())->toContain(aLineAboutGrants('stacks.credentials.revoke.agree'));
});

it('ends the grant on a yes carrying the reading\'s offer, and says what it came to and why nothing restarted', function (): void {
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered(theRevokeAsRead()), WhatBecameOfTheWork::answered(theRevokeAsEnded()));
    $screen = theGrantingScreen($ending);
    $screen->revoke(0);
    $screen->whileItRuns();
    $screen->howItIsGoing();
    $screen->agree();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($ending->asked())->toBe(['read:credentials-revoke:tdarr:plex.token', sprintf('after:credentials-revoke:%s', AStackThatChangesGrants::THE_READING), sprintf('credentials-revoke:tdarr:plex.token:%s', THE_REVOKE_READ), sprintf('after:credentials-revoke:%s', AStackThatChangesGrants::THE_END)])
        ->and($drawn->said())->toContain(
            aLineAboutGrants('stacks.credentials.revoke.done'),
            aLineAboutGrants('stacks.credentials.change.unrestarted', ['why' => 'It was stopped']),
            aLineAboutGrants('stacks.credentials.ended.rotate', ['command' => THE_ROTATE_COMMAND]),
        )
        ->and($drawn->offers())->not->toContain(aLineAboutGrants('stacks.credentials.revoke.agree'));

    $screen->backToTheCredentials();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->not->toContain(aLineAboutGrants('stacks.credentials.grants.granted', ['plugin' => 'tdarr', 'fills' => 'library-scan']));
});

it('sends nothing for a yes with no reading of that grant, nor for a grant the list does not hold', function (): void {
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered(theRevokeAsEnded()), WhatBecameOfTheWork::noOutcome());
    $screen = theGrantingScreen($ending);
    $screen->agree();
    $screen->revoke(7);
    $screen->revoke(0);
    $screen->whileItRuns();
    $screen->howItIsGoing();
    $screen->agree();

    expect($ending->asked())->toBe(['read:credentials-revoke:tdarr:plex.token', sprintf('after:credentials-revoke:%s', AStackThatChangesGrants::THE_READING)]);
});

it('asks nothing new while the stack is still at it', function (): void {
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::underway(Job::named(AStackThatChangesGrants::THE_READING)), WhatBecameOfTheWork::noOutcome());
    $screen = theGrantingScreen($ending);
    $screen->revoke(0);
    $screen->revoke(0);

    expect($ending->asked())->toBe(['read:credentials-revoke:tdarr:plex.token'])
        ->and($screen->awaitsAnOutcome())->toBeTrue();
});

it('says the session has ended when it is lost while ending a grant runs, and follows it no further', function (): void {
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::underway(Job::named(AStackThatChangesGrants::THE_READING)), WhatBecameOfTheWork::noOutcome());
    $keychain = AKeychainInMemory::working();
    $screen = theGrantingScreen($ending, keychain: $keychain);
    $screen->revoke(0);
    $screen->whileItRuns();
    $keychain->forget(theMachineWhoseGrantIsEnded()->id());
    $screen->whileItRuns();

    expect($screen->howItIsGoing()->stands->went->isSignedIn)->toBeFalse()
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(__('connection.session_has_ended'))
        ->and($screen->awaitsAnOutcome())->toBeFalse();
});

it('draws a refusal in the stack\'s words, a lost outcome, and what stood in the way', function (): void {
    $refusal = ARefusalInItsWords::said('tdarr holds no grant of plex.token', '', WhatTheRefusalNamed::nothing(), Remedy::of('Read the passwords again'));
    $refused = theGrantingScreen(AStackThatChangesGrants::sayingAtOnce(WhatBecameOfTheWork::refused($refusal)));
    $refused->revoke(0);
    $lost = theGrantingScreen(AStackThatChangesGrants::sayingAtOnce(WhatBecameOfTheWork::noOutcome()));
    $lost->revoke(0);
    $met = theGrantingScreen(AStackThatChangesGrants::sayingAtOnce(WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))));
    $met->revoke(0);

    expect(WhatTheDeviceWouldDraw::by($refused)->said())->toContain(aLineAboutGrants('stacks.credentials.change.refused'), 'tdarr holds no grant of plex.token')
        ->and(WhatTheDeviceWouldDraw::by($lost)->said())->toContain(aLineAboutGrants('stacks.credentials.change.no_outcome'))
        ->and(WhatTheDeviceWouldDraw::by($met)->said())->toContain(__(Obstacle::of(KindOfObstacle::StackDidNotAnswer)->said()));
});

it('asks the stack again for the passwords and grants when the operator asks again', function (): void {
    $safekeeping = AStackThatHoldsCredentials::holding(thePasswordsWithTheirGrants(plexsTokenGrantedToTdarr()));
    $stack = theMachineWhoseGrantIsEnded();
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $screen = new WhatItHoldsToLetThemIn($safekeeping, AStackThatChangesGrants::untouched(), AStackThatReplacesItsCertificate::untouched(), AStackThatPlays::holdingOpen(HowPlayingWasRead::said(WhatTheHouseholdIsPlaying::these())), FrozenClock::at(Instant::atEpochSeconds(WHEN_THE_GRANT_WAS_APPROVED)), $keychain, AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), AJobThatSays::nothing());
    $screen->setParams(['stack' => $stack->id()->stored()]);
    $screen->answer();
    $screen->answer();
    $screen->again();
    $screen->answer();

    expect($safekeeping->askings())->toBe(2);
});

it('a phone that holds no session says so when ending a grant', function (): void {
    $keychainless = theGrantingScreen(AStackThatChangesGrants::untouched(), signedIn: false);
    $keychainless->held = thePasswordsWithTheirGrants(plexsTokenGrantedToTdarr());
    $keychainless->revoke(0);

    expect($keychainless->howItIsGoing()->stands->went->cameBack())->toBeFalse();
});

it('reads the list after where ending a grant got to, so a grant ended on a frame no one has looked at yet is already gone', function (): void {
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered(theRevokeAsRead()), WhatBecameOfTheWork::answered(theRevokeAsEnded()));
    $screen = theGrantingScreen($ending);
    $screen->revoke(0);
    $screen->whileItRuns();
    $screen->howItIsGoing();
    $screen->agree();
    $screen->whileItRuns();

    expect(array_merge(...array_map(static fn(ACredentialAsShown $held): array => $held->grants, $screen->answer()->held)))->toBe([]);
});

it('sends no yes on an earlier reading once a grant is read again and the new reading is not in yet', function (): void {
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered(theRevokeAsRead()), WhatBecameOfTheWork::answered(theRevokeAsEnded()));
    $screen = theGrantingScreen($ending);
    $screen->revoke(0);
    $screen->whileItRuns();
    $screen->howItIsGoing();
    $screen->revoke(0);
    $screen->agree();

    expect($ending->asked())->toBe(['read:credentials-revoke:tdarr:plex.token', sprintf('after:credentials-revoke:%s', AStackThatChangesGrants::THE_READING), 'read:credentials-revoke:tdarr:plex.token']);
});

it('draws what ending the grant says while it runs', function (): void {
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::underway(Job::named(AStackThatChangesGrants::THE_READING)), WhatBecameOfTheWork::noOutcome());
    $screen = theGrantingScreen($ending, hearing: AJobThatSays::saying(WhatWasHeardFromAJob::said('Reading what tdarr holds')));
    $screen->revoke(0);
    $screen->whileItRuns();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->toContain('Reading what tdarr holds', aLineAboutGrants('stacks.credentials.change.working'))
        ->and($screen->awaitsAnOutcome(CredentialsFollowed::TheGrantChange))->toBeTrue()
        ->and($screen->awaitsAnOutcome(CredentialsFollowed::TheReplacement))->toBeFalse();
});

it('draws a grant waiting for the operator as waiting, with who asks it, offering to grant it and never to end it', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(theGrantingScreen(AStackThatChangesGrants::untouched(), thePasswordsWithTheirGrants(plexsTokenWaitingForTdarr())));

    expect($drawn->said())->toContain(
        aLineAboutGrants('stacks.credentials.grants.waiting', ['plugin' => 'tdarr', 'fills' => 'library-scan']),
        aLineAboutGrants('stacks.credentials.grants.asks', ['asks' => 'tdarr-node']),
    )->and($drawn->said())->not->toContain(aLineAboutGrants('stacks.credentials.grants.granted', ['plugin' => 'tdarr', 'fills' => 'library-scan']))
        ->and($drawn->offers())->toContain(aLineAboutGrants('stacks.credentials.grants.give'))
        ->and($drawn->offers())->not->toContain(aLineAboutGrants('stacks.credentials.grants.revoke'));
});

it('reads what giving a waiting grant would do first, labelled as nothing granted yet, with what restarts', function (): void {
    $giving = AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered(theGivingAsRead()), WhatBecameOfTheWork::noOutcome());
    $screen = theGrantingScreen($giving, thePasswordsWithTheirGrants(plexsTokenWaitingForTdarr()));
    $screen->give(0);
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($giving->asked())->toBe(['read:credentials-grant:tdarr:plex.token', sprintf('after:credentials-grant:%s', AStackThatChangesGrants::THE_READING)])
        ->and($drawn->said())->toContain(
            aLineAboutGrants('stacks.credentials.give.reading'),
            aLineAboutGrants('stacks.credentials.give.restarts', ['services' => 'tdarr-node']),
            aLineAboutGrants('stacks.credentials.give.stays', ['plugin' => 'tdarr', 'fills' => 'library-scan']),
        )
        ->and($drawn->said())->not->toContain(aLineAboutGrants('stacks.credentials.ended.held'))
        ->and($drawn->offers())->toContain(aLineAboutGrants('stacks.credentials.give.agree'));
});

it('gives the waiting grant on a yes carrying the reading\'s offer, and lists it granted afterwards', function (): void {
    $giving = AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered(theGivingAsRead()), WhatBecameOfTheWork::answered(theGivingAsDone()));
    $screen = theGrantingScreen($giving, thePasswordsWithTheirGrants(plexsTokenWaitingForTdarr()));
    $screen->give(0);
    $screen->whileItRuns();
    $screen->howItIsGoing();
    $screen->agree();
    $screen->whileItRuns();

    expect($giving->asked())->toBe([
        'read:credentials-grant:tdarr:plex.token', sprintf('after:credentials-grant:%s', AStackThatChangesGrants::THE_READING),
        sprintf('credentials-grant:tdarr:plex.token:%s', THE_GIVING_READ), sprintf('after:credentials-grant:%s', AStackThatChangesGrants::THE_END),
    ])->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aLineAboutGrants('stacks.credentials.give.done'));

    $screen->backToTheCredentials();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aLineAboutGrants('stacks.credentials.grants.granted', ['plugin' => 'tdarr', 'fills' => 'library-scan']));
});

it('asks nothing to end a grant that waits, nor to give one already granted', function (): void {
    $waiting = AStackThatChangesGrants::untouched();
    $waitingScreen = theGrantingScreen($waiting, thePasswordsWithTheirGrants(plexsTokenWaitingForTdarr()));
    $waitingScreen->revoke(0);
    $granted = AStackThatChangesGrants::untouched();
    $grantedScreen = theGrantingScreen($granted);
    $grantedScreen->give(0);

    expect($waiting->asked())->toBe([])
        ->and($granted->asked())->toBe([]);
});

it('opened at a waiting grant by its name, reads what giving it would do, once, and asks nothing for a name that is no waiting grant', function (): void {
    $giving = AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered(theGivingAsRead()), WhatBecameOfTheWork::noOutcome());
    $screen = theGrantingScreen($giving, thePasswordsWithTheirGrants(plexsTokenWaitingForTdarr()), openedAt: 'plex.token@tdarr');
    $screen->answer();
    $elsewhere = AStackThatChangesGrants::untouched();
    theGrantingScreen($elsewhere, thePasswordsWithTheirGrants(plexsTokenWaitingForTdarr()), openedAt: 'jellyfin.key@tdarr');
    $granted = AStackThatChangesGrants::untouched();
    theGrantingScreen($granted, openedAt: 'plex.token@tdarr');

    expect(array_values(array_filter($giving->asked(), static fn(string $asked): bool => str_starts_with($asked, 'read:'))))->toBe(['read:credentials-grant:tdarr:plex.token'])
        ->and($screen->openedFor)->toBe('plex.token@tdarr')
        ->and($elsewhere->asked())->toBe([])
        ->and($granted->asked())->toBe([]);
});

it('says beside the operator\'s own credential that a grant of it is theirs, and why the plugin\'s service is not handed it while it waits', function (): void {
    $waiting = WhatTheDeviceWouldDraw::by(theGrantingScreen(AStackThatChangesGrants::untouched(), YoursOnAPlugin::held(YoursOnAPlugin::waiting())));
    $granted = WhatTheDeviceWouldDraw::by(theGrantingScreen(AStackThatChangesGrants::untouched(), YoursOnAPlugin::held(YoursOnAPlugin::granted())));
    $services = WhatTheDeviceWouldDraw::by(theGrantingScreen(AStackThatChangesGrants::untouched(), thePasswordsWithTheirGrants(plexsTokenWaitingForTdarr())));
    $why = aLineAboutGrants('stacks.credentials.grants.why_yours', ['plugin' => 'tdarr']);

    expect($waiting->said())->toContain(YoursOnAPlugin::NAME, aLineAboutGrants('stacks.credentials.grants.is_yours'), $why, aLineAboutGrants('stacks.credentials.grants.handed_to', ['asks' => 'tdarr-node']))
        ->and($waiting->offers())->toContain(aLineAboutGrants('stacks.credentials.grants.give'))
        ->and($granted->said())->toContain(aLineAboutGrants('stacks.credentials.grants.is_yours'))
        ->and($granted->said())->not->toContain($why)
        ->and($services->said())->not->toContain(aLineAboutGrants('stacks.credentials.grants.is_yours'))
        ->and($services->said())->not->toContain($why);
});

it('shows a grant of the operator\'s own that the list does not hold as theirs, by its setting', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(theGrantingScreen(AStackThatChangesGrants::untouched(), thePasswordsWithTheirGrants(YoursOnAPlugin::waiting())));

    expect($drawn->said())->toContain(aLineAboutGrants('stacks.credentials.grants.yours', ['credential' => YoursOnAPlugin::SETTING]));
});

it('reads what giving or ending a grant of the operator\'s own would do as a change to theirs', function (ChangingAGrant $how, string $stays): void {
    $grant = $how === ChangingAGrant::Give ? YoursOnAPlugin::waiting() : YoursOnAPlugin::granted();
    $held = YoursOnAPlugin::held($grant);
    $read = WhatAGrantChangeCameTo::of(AGrantChange::read($how, 'the-offer', $grant, Services::these(ServiceId::called('tdarr-node')), WhatAnEndLeaves::nothing()), $held);
    $screen = theGrantingScreen(AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered($read), WhatBecameOfTheWork::noOutcome()), $held);
    $how === ChangingAGrant::Give ? $screen->give(0) : $screen->revoke(0);
    $screen->whileItRuns();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(
        aLineAboutGrants('stacks.credentials.change.grant_yours', ['credential' => YoursOnAPlugin::NAME, 'plugin' => 'tdarr', 'fills' => 'usenet']),
        aLineAboutGrants($stays, ['plugin' => 'tdarr', 'fills' => 'usenet']),
    );
})->with([
    'giving it' => [ChangingAGrant::Give, 'stacks.credentials.give.stays_yours'],
    'ending it' => [ChangingAGrant::Revoke, 'stacks.credentials.revoke.stays_yours'],
]);

it('offers neither ending nor giving a grant whose owner or standing this app has no word for, says the app has to be updated, and asks nothing on a tap', function (): void {
    $theirs = ACredentialGrant::ofSomeoneElse(APluginId::called('tdarr'), 'plex.token', Services::these(ServiceId::called('plex')), 'library-scan', AMomentAsWritten::inSeconds(''));
    $somehow = plexsTokenGrantedToTdarr()->standing(WhetherAGrantCrosses::Something);
    $changing = AStackThatChangesGrants::untouched();
    $screen = theGrantingScreen($changing, thePasswordsWithTheirGrants($theirs, $somehow));
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->revoke(0);
    $screen->give(1);

    expect($drawn->said())->toContain(aLineAboutGrants(TheWordsForSomethingElse::NOT_OFFERED), aLineAboutGrants(TheWordsForSomethingElse::SAID))
        ->and($drawn->offers())->not->toContain(aLineAboutGrants('stacks.credentials.grants.revoke'))
        ->and($drawn->offers())->not->toContain(aLineAboutGrants('stacks.credentials.grants.give'))
        ->and($changing->asked())->toBe([]);
});

it('shows a grant whose crossing this app has no word for as such, offers neither ending nor giving it, says the app has to be updated, and asks nothing on a tap', function (): void {
    $changing = AStackThatChangesGrants::untouched();
    $screen = theGrantingScreen($changing, thePasswordsWithTheirGrants(plexsTokenGrantedToTdarr()->standing(WhetherAGrantCrosses::Something)));
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->revoke(0);
    $screen->give(0);

    expect($drawn->said())->toContain(aLineAboutGrants(TheWordsForSomethingElse::SAID), aLineAboutGrants(TheWordsForSomethingElse::NOT_OFFERED))
        ->and($drawn->offers())->not->toContain(aLineAboutGrants('stacks.credentials.grants.revoke'))
        ->and($drawn->offers())->not->toContain(aLineAboutGrants('stacks.credentials.grants.give'))
        ->and($changing->asked())->toBe([]);
});

it('offers no yes to a reading that names the grant in a word this app has no word for, though the listed grant had one, and sends nothing on a tap', function (): void {
    $theirs = ACredentialGrant::ofSomeoneElse(APluginId::called('tdarr'), 'plex.token', Services::these(ServiceId::called('plex')), 'library-scan', AMomentAsWritten::inSeconds((string) WHEN_THE_GRANT_WAS_APPROVED));
    $read = WhatAGrantChangeCameTo::of(AGrantChange::read(ChangingAGrant::Revoke, THE_REVOKE_READ, $theirs, Services::none(), whatEndingTheTokenLeaves()), thePasswordsWithTheirGrants(plexsTokenGrantedToTdarr()));
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::answered($read), WhatBecameOfTheWork::answered(theRevokeAsEnded()));
    $screen = theGrantingScreen($ending);
    $screen->revoke(0);
    $screen->whileItRuns();
    $screen->howItIsGoing();
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->agree();

    expect($drawn->said())->toContain(aLineAboutGrants(TheWordsForSomethingElse::NOT_OFFERED))
        ->and($drawn->offers())->not->toContain(aLineAboutGrants('stacks.credentials.revoke.agree'))
        ->and($ending->asked())->toBe(['read:credentials-revoke:tdarr:plex.token', sprintf('after:credentials-revoke:%s', AStackThatChangesGrants::THE_READING)]);
});

it('draws the stack\'s own words and every way out where ending a grant stopped on a problem', function (): void {
    $refused = Obstacle::refusedSaying(AProblemSent::read('A folder was left behind at the mount point'));
    $screen = theGrantingScreen(AStackThatChangesGrants::sayingAtOnce(WhatBecameOfTheWork::met($refused)));
    $screen->revoke(0);
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->toContain(...AProblemSent::drawnAs('A folder was left behind at the mount point'))
        ->and($drawn)->not->toContain(__(KindOfObstacle::StackDidNotAnswer->said()));
});
