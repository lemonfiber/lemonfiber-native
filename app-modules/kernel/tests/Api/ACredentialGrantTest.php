<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_keys;
use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\AGrantAsked;
use Modules\Kernel\Api\AGrantChange;
use Modules\Kernel\Api\AGrantChangeAgreed;
use Modules\Kernel\Api\AGrantChangeWasNotRead;
use Modules\Kernel\Api\AGrantEnded;
use Modules\Kernel\Api\AGrantNamed;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\ChangingAGrant;
use Modules\Kernel\Api\CredentialGrantSaysNothing;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\NotAWordToSend;
use Modules\Kernel\Api\Remarks;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheCredentialGrants;
use Modules\Kernel\Api\TheCredentialsHeld;
use Modules\Kernel\Api\TheGrantsAsked;
use Modules\Kernel\Api\TheGrantsEnded;
use Modules\Kernel\Api\ThePlugins;
use Modules\Kernel\Api\WhatAGrantChangeCameTo;
use Modules\Kernel\Api\WhatAnEndLeaves;
use Modules\Kernel\Api\WhatTheStoreProtects;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Kernel\Api\WhoseCredentialItIs;

use function sprintf;

use Tests\Support\APluginAsItArrives;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhoseTheGrantSays;
use Tests\Support\YoursOnAPlugin;

/** The Plex token granted to this plugin. */
function thePlexTokenGrantedTo(string $plugin): ACredentialGrant
{
    return ACredentialGrant::of(APluginId::called($plugin), 'plex.token', ServiceId::called('plex'), 'library-scan', AMomentAsWritten::inSeconds('1761321600'));
}

it('keeps the plugin, the credential, whose it is, what it fills and when it was approved', function (): void {
    $grant = thePlexTokenGrantedTo('tdarr');
    $unstamped = ACredentialGrant::of(APluginId::called('tdarr'), 'plex.token', ServiceId::called('plex'), 'library-scan', AMomentAsWritten::inSeconds(''));

    expect([$grant->plugin()->named(), $grant->credential(), WhoseTheGrantSays::of($grant), $grant->fills(), whenItWasApproved($grant)])
        ->toBe(['tdarr', 'plex.token', 'plex', 'library-scan', '1761321600'])
        ->and(whenItWasApproved($unstamped))->toBe('unsaid');
});

it('refuses a grant that will not say which credential, or what for', function (string $credential, string $fills, string $field): void {
    expect(fn(): ACredentialGrant => ACredentialGrant::of(APluginId::called('tdarr'), $credential, ServiceId::called('plex'), $fills, AMomentAsWritten::inSeconds('')))
        ->toThrow(CredentialGrantSaysNothing::class, sprintf('`%s`', $field));
})->with([
    ['', 'library-scan', 'credential'],
    ['plex.token', ' ', 'for'],
]);

it('is the same grant only for the same credential to the same plugin', function (): void {
    $other = ACredentialGrant::of(APluginId::called('tdarr'), 'jellyfin.key', ServiceId::called('jellyfin'), 'library-scan', AMomentAsWritten::inSeconds(''));

    expect(thePlexTokenGrantedTo('tdarr')->isTheSameAs(thePlexTokenGrantedTo('tdarr')))->toBeTrue()
        ->and(thePlexTokenGrantedTo('tdarr')->isTheSameAs(thePlexTokenGrantedTo('bazarr')))->toBeFalse()
        ->and(thePlexTokenGrantedTo('tdarr')->isTheSameAs($other))->toBeFalse();
});

it('keeps grants in the stack\'s order', function (): void {
    $grants = TheCredentialGrants::of(...['first' => thePlexTokenGrantedTo('tdarr'), 'second' => thePlexTokenGrantedTo('bazarr')]);

    expect($grants)->toHaveCount(2)
        ->and(array_keys(iterator_to_array($grants, preserve_keys: true)))->toBe([0, 1]);
});

it('reads a change apart from one made, and a yes only against a reading of that change to that grant', function (): void {
    $restarts = Services::these(ServiceId::called('tdarr'));
    $leaves = WhatAnEndLeaves::said(held: true, rotate: ' lemonfiber credentials --rotate plex.token ');
    $read = AGrantChange::read(ChangingAGrant::Revoke, ' revoke-1 ', thePlexTokenGrantedTo('tdarr'), $restarts, $leaves);
    $done = AGrantChange::done(ChangingAGrant::Revoke, ' revoke-1 ', thePlexTokenGrantedTo('tdarr'), $restarts, ' It was stopped ', $leaves);
    $agreed = AGrantChangeAgreed::after($read, ChangingAGrant::Revoke, thePlexTokenGrantedTo('tdarr'));

    expect([$read->how(), $read->agreement(), $read->wasDone(), $read->unrestarted(), $read->restarts(), $read->leaves()])->toBe([ChangingAGrant::Revoke, 'revoke-1', false, '', $restarts, $leaves])
        ->and([$done->agreement(), $done->wasDone(), $done->unrestarted(), $done->grant()->credential()])->toBe(['revoke-1', true, 'It was stopped', 'plex.token'])
        ->and($read->readsAChangeOf(ChangingAGrant::Revoke, thePlexTokenGrantedTo('tdarr')))->toBeTrue()
        ->and($read->readsAChangeOf(ChangingAGrant::Give, thePlexTokenGrantedTo('tdarr')))->toBeFalse()
        ->and($read->readsAChangeOf(ChangingAGrant::Revoke, thePlexTokenGrantedTo('bazarr')))->toBeFalse()
        ->and($done->readsAChangeOf(ChangingAGrant::Revoke, thePlexTokenGrantedTo('tdarr')))->toBeFalse()
        ->and(AGrantChange::read(ChangingAGrant::Revoke, ' ', thePlexTokenGrantedTo('tdarr'), $restarts, $leaves)->readsAChangeOf(ChangingAGrant::Revoke, thePlexTokenGrantedTo('tdarr')))->toBeFalse()
        ->and([$agreed->how(), $agreed->agreement(), $agreed->grant()->credential()])->toBe([ChangingAGrant::Revoke, 'revoke-1', 'plex.token']);
});

it('refuses a yes to a change with no reading of that change to quote', function (): void {
    $done = AGrantChange::done(ChangingAGrant::Revoke, 'revoke-1', thePlexTokenGrantedTo('tdarr'), Services::none(), '', WhatAnEndLeaves::nothing());
    $read = AGrantChange::read(ChangingAGrant::Revoke, 'revoke-1', thePlexTokenGrantedTo('tdarr'), Services::none(), WhatAnEndLeaves::nothing());

    expect(fn(): AGrantChangeAgreed => AGrantChangeAgreed::after($done, ChangingAGrant::Revoke, thePlexTokenGrantedTo('tdarr')))
        ->toThrow(AGrantChangeWasNotRead::class, '`credentials-revoke` of `plex.token` to `tdarr` was agreed to with no reading of it to quote.')
        ->and(fn(): AGrantChangeAgreed => AGrantChangeAgreed::after($read, ChangingAGrant::Give, thePlexTokenGrantedTo('tdarr')))
        ->toThrow(AGrantChangeWasNotRead::class, '`credentials-grant` of `plex.token` to `tdarr` was agreed to with no reading of it to quote.');
});

it('carries a change beside the credentials and grants the stack answered it with', function (): void {
    $grants = TheCredentialGrants::of(thePlexTokenGrantedTo('tdarr'));
    $held = TheCredentialsHeld::of(WhatTheStoreProtects::said('Plain files', Remarks::of(), Remarks::of()), $grants);
    $change = AGrantChange::read(ChangingAGrant::Give, 'grant-1', thePlexTokenGrantedTo('tdarr'), Services::none(), WhatAnEndLeaves::nothing());
    $came = WhatAGrantChangeCameTo::of($change, $held);

    expect($held->grants())->toBe($grants)
        ->and($came->change())->toBe($change)
        ->and($came->held())->toBe($held);
});

it('names each change by the action asking it', function (): void {
    expect(ChangingAGrant::Give->asked())->toBe('credentials-grant')
        ->and(ChangingAGrant::Revoke->asked())->toBe('credentials-revoke');
});

it('says what an end leaves: the copy a plugin may hold and the command that takes it back, and nothing for a grant given', function (): void {
    $said = WhatAnEndLeaves::said(held: true, rotate: ' lemonfiber credentials --rotate plex.token ');

    expect([$said->mayStillHold(), $said->rotate()])->toBe([true, 'lemonfiber credentials --rotate plex.token'])
        ->and([WhatAnEndLeaves::nothing()->mayStillHold(), WhatAnEndLeaves::nothing()->rotate()])->toBe([false, '']);
});

it('keeps each grant an act ended with what ending it leaves, in the stack\'s order', function (): void {
    $leaves = WhatAnEndLeaves::said(held: false, rotate: '');
    $ended = TheGrantsEnded::these(AGrantEnded::of(thePlexTokenGrantedTo('tdarr'), $leaves), AGrantEnded::of(thePlexTokenGrantedTo('bazarr'), $leaves));
    $plugins = [];

    foreach ($ended as $end) {
        $plugins[] = $end->grant()->plugin()->named();
        expect($end->leaves())->toBe($leaves);
    }

    expect($ended)->toHaveCount(2)
        ->and($plugins)->toBe(['tdarr', 'bazarr'])
        ->and(TheGrantsEnded::these())->toHaveCount(0);
});

it('holds who asks a grant and whether it crosses, and filters the grants by how they stand', function (): void {
    $waiting = thePlexTokenGrantedTo('tdarr')->askedBy(ServiceId::called('tdarr-node'))->standing(WhetherAGrantCrosses::Waiting);
    $grants = TheCredentialGrants::of(thePlexTokenGrantedTo('bazarr'), $waiting);

    expect([[...$waiting->asks()], $waiting->state()])->toEqual([[ServiceId::called('tdarr-node')], WhetherAGrantCrosses::Waiting])
        ->and([thePlexTokenGrantedTo('bazarr')->asks()->isEmpty(), thePlexTokenGrantedTo('bazarr')->state()])->toBe([true, WhetherAGrantCrosses::Granted])
        ->and(iterator_to_array($grants->standing(WhetherAGrantCrosses::Waiting), preserve_keys: false))->toBe([$waiting])
        ->and($grants->standing(WhetherAGrantCrosses::Granted))->toHaveCount(1);
});

/** When a grant was approved, in seconds since the epoch, or that the stack did not say. */
function whenItWasApproved(ACredentialGrant $grant): string
{
    return $grant->approved()->read(
        read: static fn(Instant $at): TheWordCarriedOut => new TheWordCarriedOut((string) $at->epochSeconds()),
        unreadable: static fn(): TheWordCarriedOut => new TheWordCarriedOut('unsaid'),
    )->said;
}

it('asks for a grant by the line the stack names it with, and refuses one with no line', function (): void {
    $asked = AGrantAsked::of(thePlexTokenGrantedTo('tdarr'), 'plex.token@tdarr');
    $granting = TheGrantsAsked::these(...['first' => $asked, 'second' => AGrantAsked::of(thePlexTokenGrantedTo('bazarr'), 'plex.token@bazarr')]);

    expect([$asked->grant()->credential(), $asked->approval()])->toBe(['plex.token', 'plex.token@tdarr'])
        ->and(iterator_to_array($granting->approvals(), preserve_keys: false))->toBe(['plex.token@tdarr', 'plex.token@bazarr'])
        ->and($granting)->toHaveCount(2)
        ->and(array_keys(iterator_to_array($granting, preserve_keys: true)))->toBe([0, 1])
        ->and(fn(): AGrantAsked => AGrantAsked::of(thePlexTokenGrantedTo('tdarr'), ' '))->toThrow(CredentialGrantSaysNothing::class, '`approval`');
});

it('names a grant as `<setting>@<plugin>`, knows the grant it names, and refuses a blank name', function (): void {
    $named = AGrantNamed::of(thePlexTokenGrantedTo('tdarr'));

    expect($named->namedInAPath())->toBe('plex.token@tdarr')
        ->and(AGrantNamed::called('plex.token@tdarr')->names(thePlexTokenGrantedTo('tdarr')))->toBeTrue()
        ->and(AGrantNamed::called('plex.token@tdarr')->names(thePlexTokenGrantedTo('bazarr')))->toBeFalse()
        ->and(fn(): AGrantNamed => AGrantNamed::called(' '))->toThrow(CredentialGrantSaysNothing::class, '`name` blank');
});

it('keeps only the grants to one plugin, in the stack\'s order', function (): void {
    $grants = TheCredentialGrants::of(thePlexTokenGrantedTo('tdarr'), thePlexTokenGrantedTo('bazarr'), thePlexTokenGrantedTo('tdarr'));

    expect($grants->toPlugin(APluginId::called('tdarr')))->toHaveCount(2)
        ->and($grants->toPlugin(APluginId::called('sonarr')))->toHaveCount(0);
});

it('carries the operator\'s own credential as theirs, with no service it could be shown as', function (): void {
    $yours = ACredentialGrant::ofTheOperators(APluginId::called('tdarr'), 'USENET_PASS', 'usenet', AMomentAsWritten::inSeconds('1761321600'));

    expect([$yours->plugin()->named(), $yours->credential(), $yours->whose(), $yours->fills(), whenItWasApproved($yours)])
        ->toBe(['tdarr', 'USENET_PASS', WhoseCredentialItIs::TheOperators, 'usenet', '1761321600'])
        ->and($yours->ofService()->isEmpty())->toBeTrue()
        ->and(thePlexTokenGrantedTo('tdarr')->whose())->toBe(WhoseCredentialItIs::AServices)
        ->and($yours->askedBy(ServiceId::called('tdarr-node'))->standing(WhetherAGrantCrosses::Waiting)->whose())->toBe(WhoseCredentialItIs::TheOperators)
        ->and(fn(): ACredentialGrant => ACredentialGrant::ofTheOperators(APluginId::called('tdarr'), ' ', 'usenet', AMomentAsWritten::inSeconds('')))->toThrow(CredentialGrantSaysNothing::class, '`credential`')
        ->and(fn(): ACredentialGrant => ACredentialGrant::ofTheOperators(APluginId::called('tdarr'), 'USENET_PASS', ' ', AMomentAsWritten::inSeconds('')))->toThrow(CredentialGrantSaysNothing::class, '`for`');
});

it('knows whether any grant in a list is of the operator\'s own credential, wherever it stands in it', function (): void {
    $plexs = thePlexTokenGrantedTo('tdarr');
    $yours = YoursOnAPlugin::granted();
    $leaves = WhatAnEndLeaves::nothing();

    expect(TheCredentialGrants::of($plexs, $yours)->includeTheOperatorsOwn())->toBeTrue()
        ->and(TheCredentialGrants::of($plexs)->includeTheOperatorsOwn())->toBeFalse()
        ->and(TheGrantsAsked::these(AGrantAsked::of($plexs, 'plex.token@tdarr'), AGrantAsked::of($yours, 'USENET_PASS@tdarr'))->includeTheOperatorsOwn())->toBeTrue()
        ->and(TheGrantsAsked::these(AGrantAsked::of($plexs, 'plex.token@tdarr'))->includeTheOperatorsOwn())->toBeFalse()
        ->and(TheGrantsEnded::these(AGrantEnded::of($plexs, $leaves), AGrantEnded::of($yours, $leaves))->includeTheOperatorsOwn())->toBeTrue()
        ->and(TheGrantsEnded::these(AGrantEnded::of($plexs, $leaves))->includeTheOperatorsOwn())->toBeFalse();
});

it('knows a reading of the plugins that names a grant of the operator\'s own, in each place one stands', function (ThePlugins $plugins): void {
    expect($plugins->namesTheOperatorsOwn())->toBeTrue();
})->with([
    'declined, on the listing' => [YoursOnAPlugin::declinedOnTheListing()],
    'asked by an install' => [YoursOnAPlugin::askedByAnInstall()],
    'ended by an install' => [YoursOnAPlugin::endedByAnInstall()],
    'declined by an install' => [YoursOnAPlugin::declinedByAnInstall()],
    'given again by an install put back' => [YoursOnAPlugin::givenAgainByAnInstall()],
    'asked by an update' => [YoursOnAPlugin::askedByAnUpdate()],
    'given again by an update going back' => [YoursOnAPlugin::givenAgainByAnUpdate()],
    'ended by a removal' => [YoursOnAPlugin::endedByARemoval()],
    'ended by a removal going back' => [YoursOnAPlugin::endedByARemovalGoingBack()],
]);

it('knows a reading of the plugins that names none of the operator\'s own, a service\'s among them', function (ThePlugins $plugins): void {
    expect($plugins->namesTheOperatorsOwn())->toBeFalse();
})->with([
    'an update touching none' => [YoursOnAPlugin::untouched()],
    'the listing' => [APluginAsItArrives::theListing()],
    'a service\'s, declined on the listing' => [APluginAsItArrives::theListingWithAGrantDeclined()],
    'a service\'s, asked by an install' => [APluginAsItArrives::theGrantingReading()],
    'a service\'s, ended by a removal' => [APluginAsItArrives::theRemovalReadingThatEndsAGrant()],
    'an install put back' => [APluginAsItArrives::thePutBack()],
    'a proof asked alone' => [APluginAsItArrives::theProof()],
]);

it('holds a grant whose owner or standing this app has no word for as one nothing may be asked of, refusing it before anything is sent', function (): void {
    $theirs = ACredentialGrant::ofSomeoneElse(APluginId::called('tdarr'), 'plex.token', Services::these(ServiceId::called('plex')), 'library-scan', AMomentAsWritten::unwritten());
    $somehow = thePlexTokenGrantedTo('tdarr')->standing(WhetherAGrantCrosses::Something);
    $read = AGrantChange::read(ChangingAGrant::Revoke, 'revoke-1', $theirs, Services::none(), WhatAnEndLeaves::said(held: false, rotate: ''));

    expect([$theirs->whose(), $theirs->isOffered(), $somehow->isOffered(), thePlexTokenGrantedTo('tdarr')->isOffered()])->toBe([WhoseCredentialItIs::Something, false, false, true])
        ->and(thePlexTokenGrantedTo('tdarr')->toBeChanged()->credential())->toBe('plex.token')
        ->and(static fn(): ACredentialGrant => $theirs->toBeChanged())->toThrow(NotAWordToSend::class, 'A grant this app has no word for')
        ->and(static fn(): ACredentialGrant => $somehow->toBeChanged())->toThrow(NotAWordToSend::class)
        ->and(static fn(): AGrantChangeAgreed => AGrantChangeAgreed::after($read, ChangingAGrant::Revoke, $theirs))->toThrow(NotAWordToSend::class, 'A grant this app has no word for')
        ->and(static fn(): AGrantChangeAgreed => AGrantChangeAgreed::after($read, ChangingAGrant::Revoke, thePlexTokenGrantedTo('tdarr')))->toThrow(NotAWordToSend::class, 'A grant this app has no word for')
        ->and(iterator_to_array(TheGrantsAsked::these(AGrantAsked::of($theirs, 'plex.token@tdarr'), AGrantAsked::of(thePlexTokenGrantedTo('tdarr'), 'plex.token@bazarr'))->approvals(), preserve_keys: false))->toBe(['plex.token@bazarr']);
});
