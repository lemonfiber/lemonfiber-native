<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowExtendingItIsGoing;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\ThePlugins;
use Modules\Operator\Internal\Screens\WhatExtendsThisStack;
use Tests\Support\APluginAsItArrives;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AStackThatExtendsItself;
use Tests\Support\Fakes\AStackThatHoldsCredentials;
use Tests\Support\ThePluginsScreen;
use Tests\Support\WhatTheDeviceWouldDraw;
use Tests\Support\YoursOnAPlugin;

/*
|--------------------------------------------------------------------------
| The plugins screen, where a grant is of the operator's own credential
|--------------------------------------------------------------------------
|
| Its own file because the credentials read stands beside the plugins read
| here, which nothing else on that screen asks for.
|
*/

function theMachineHandingOverYours(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('y', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
}

/** The screen with the answer to a rehearsal in front of the operator. */
function yoursRehearsed(AStackThatExtendsItself $extending, AStackThatHoldsCredentials $safekeeping, ?AKeychainInMemory $keychain = null): WhatExtendsThisStack
{
    $screen = ThePluginsScreen::on(theMachineHandingOverYours(), $extending, $keychain, safekeeping: $safekeeping);
    $screen->installOne();
    $screen->source = 'tdarr';
    $screen->rehearse();
    $screen->whileItRuns();
    $screen->answer();

    return $screen;
}

function aStackAnsweringTheRehearsalWith(ThePlugins $plugins): AStackThatExtendsItself
{
    return AStackThatExtendsItself::listing(
        APluginAsItArrives::theListing(),
        HowExtendingItIsGoing::underway(Job::named('j-1')),
        HowExtendingItIsGoing::done($plugins),
        HowExtendingItIsGoing::underway(Job::named('j-2')),
    );
}

/** @param array<string, string> $with */
function aLineAboutYours(string $key, array $with = []): string
{
    $said = __($key, $with);

    return is_string($said) ? $said : '';
}

it('asks for the operator\'s own credential as theirs, by the name the credentials read gives it, with a switch of its own that starts off', function (): void {
    $safekeeping = AStackThatHoldsCredentials::holding(YoursOnAPlugin::held());
    $extending = aStackAnsweringTheRehearsalWith(YoursOnAPlugin::askedByAnInstall());
    $screen = yoursRehearsed($extending, $safekeeping);
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $switch = aLineAboutYours('plugins.granting.approve_yours', ['credential' => YoursOnAPlugin::NAME, 'plugin' => 'Tdarr']);

    expect($drawn->said())->toContain(
        aLineAboutYours('stacks.credentials.grants.yours', ['credential' => YoursOnAPlugin::NAME]),
        aLineAboutYours('plugins.granting.for', ['fills' => 'usenet']),
        aLineAboutYours('stacks.credentials.grants.handed_to', ['asks' => 'tdarr-node']),
        aLineAboutYours('plugins.granting.each'),
    )->and($drawn->said())->not->toContain(aLineAboutYours('stacks.credentials.grants.asks', ['asks' => 'tdarr-node']))
        ->and($drawn->offers())->toContain($switch)
        ->and($screen->answer()->install->granting[0]->switch->on ?? null)->toBeFalse()
        ->and($safekeeping->askings())->toBe(1);

    $screen->agree();

    expect($extending->asked())->toBe(['rehearse:tdarr', 'after:j-1', sprintf('install:tdarr:%s: declined:%s', APluginAsItArrives::AGREEMENT, YoursOnAPlugin::GRANT_APPROVAL)]);
});

it('hands the operator\'s own credential over only where its own switch was turned on, and still calls it by name', function (): void {
    $safekeeping = AStackThatHoldsCredentials::holding(YoursOnAPlugin::held());
    $extending = aStackAnsweringTheRehearsalWith(YoursOnAPlugin::askedByAnInstall());
    $screen = yoursRehearsed($extending, $safekeeping);
    $screen->approve(1);

    expect($screen->answer()->install->granting[0]->switch->on ?? null)->toBeTrue()
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aLineAboutYours('stacks.credentials.grants.yours', ['credential' => YoursOnAPlugin::NAME]))
        ->and($safekeeping->askings())->toBe(1);

    $screen->agree();

    expect($extending->asked())->toBe(['rehearse:tdarr', 'after:j-1', sprintf('install:tdarr:%s:%s', APluginAsItArrives::AGREEMENT, YoursOnAPlugin::GRANT_APPROVAL)]);
});

it('says it is the operator\'s own by its setting where the credentials read does not name it', function (AStackThatHoldsCredentials $safekeeping): void {
    $drawn = WhatTheDeviceWouldDraw::by(yoursRehearsed(aStackAnsweringTheRehearsalWith(YoursOnAPlugin::askedByAnInstall()), $safekeeping));

    expect($drawn->said())->toContain(aLineAboutYours('stacks.credentials.grants.yours', ['credential' => YoursOnAPlugin::SETTING]))
        ->and($drawn->offers())->toContain(aLineAboutYours('plugins.granting.approve_yours', ['credential' => YoursOnAPlugin::SETTING, 'plugin' => 'Tdarr']));
})->with([
    'a read that did not answer' => [fn(): AStackThatHoldsCredentials => AStackThatHoldsCredentials::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer))],
    'a read that does not list it' => [fn(): AStackThatHoldsCredentials => AStackThatHoldsCredentials::holding(YoursOnAPlugin::heldNowhere())],
]);

it('lets go of a session the credentials read is refused on', function (): void {
    $keychain = AKeychainInMemory::working();
    yoursRehearsed(aStackAnsweringTheRehearsalWith(YoursOnAPlugin::askedByAnInstall()), AStackThatHoldsCredentials::met(Obstacle::of(KindOfObstacle::CredentialWasRefused)), $keychain);

    expect($keychain->isHolding(theMachineHandingOverYours()->id()))->toBeFalse();
});

it('reads the credentials only where a grant on the screen is of the operator\'s own', function (): void {
    $safekeeping = AStackThatHoldsCredentials::holding(YoursOnAPlugin::held());
    yoursRehearsed(aStackAnsweringTheRehearsalWith(APluginAsItArrives::theGrantingReading()), $safekeeping);

    expect($safekeeping->askings())->toBe(0);
});

it('shows a credential of the operator\'s own that waits as theirs, with why the plugin\'s service is not handed it', function (): void {
    $screen = ThePluginsScreen::on(theMachineHandingOverYours(), AStackThatExtendsItself::listing(YoursOnAPlugin::declinedOnTheListing()), safekeeping: AStackThatHoldsCredentials::holding(YoursOnAPlugin::held()));
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(
        aLineAboutYours('plugins.declined.heading'),
        aLineAboutYours('stacks.credentials.grants.yours', ['credential' => YoursOnAPlugin::NAME]),
        aLineAboutYours('stacks.credentials.grants.why_yours', ['plugin' => 'Tdarr']),
        aLineAboutYours('plugins.granting.for', ['fills' => 'usenet']),
        aLineAboutYours('plugins.declined.cure'),
    )->and($said)->not->toContain(aLineAboutYours('plugins.declined.for', ['fills' => 'usenet']));
});

it('says a grant of the operator\'s own that an install, an update or a removal ends or gives again is theirs', function (ThePlugins $plugins): void {
    $drawn = WhatTheDeviceWouldDraw::by(yoursRehearsed(aStackAnsweringTheRehearsalWith($plugins), AStackThatHoldsCredentials::holding(YoursOnAPlugin::held())));

    expect($drawn->said())->toContain(aLineAboutYours('stacks.credentials.grants.yours', ['credential' => YoursOnAPlugin::NAME]));
})->with([
    'asked by an update' => [YoursOnAPlugin::askedByAnUpdate()],
    'ended by an install' => [YoursOnAPlugin::endedByAnInstall()],
    'given again by an install put back' => [YoursOnAPlugin::givenAgainByAnInstall()],
    'given again by an update going back' => [YoursOnAPlugin::givenAgainByAnUpdate()],
    'ended by a removal' => [YoursOnAPlugin::endedByARemoval()],
    'ended by a removal going back' => [YoursOnAPlugin::endedByARemovalGoingBack()],
]);
