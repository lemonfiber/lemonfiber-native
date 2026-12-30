<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ASecret;
use Modules\Kernel\Api\ASecretToEnter;
use Modules\Kernel\Api\AServiceReadingIt;
use Modules\Kernel\Api\AServiceWaiting;
use Modules\Kernel\Api\ASettingValue;
use Modules\Kernel\Api\Credential;
use Modules\Kernel\Api\CredentialIsSpent;
use Modules\Kernel\Api\EnteringASecret;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheSecretAsEntered;
use Modules\Kernel\Api\TheSecretsRead;
use Modules\Kernel\Api\TheServicesReadingIt;
use Modules\Kernel\Api\TheServicesSettings;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheSettingsRead;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheChangeReaches;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhereASecretCameFrom;
use Modules\Kernel\Api\WhoseASettingIs;
use Modules\Sdk\Api\PinnedClients;
use Modules\Sdk\Api\SecretKeepers;
use Modules\Sdk\Api\SettingsAreUnreadable;
use Modules\Sdk\Api\WhatTheSecretCameTo;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\AStepLeftUnsettled;
use Tests\Support\Fakes\AStackThatTakesASecret;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheProofsAnActOwed;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WaysOut;
use Tests\Support\WhatTheContractAccepts;

// The EnteringASecret contract, run against the adapter and against the fake.

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** The value entered throughout, which nothing read back may carry. */
const THE_VALUE_ENTERED = 'wg-private-key-typed-on-the-phone';

/** The stack a secret is entered on. */
function aStackASecretIsEnteredOn(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('e', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('c', Fingerprint::CHARACTERS)),
    );
}

/** The session a secret is entered with. */
function theSessionASecretIsEnteredWith(): Session
{
    return Session::of('a-session-not-a-secret');
}

/** The value for the tunnel's key, as a credential not yet spent. */
function theTunnelsKey(): ASecretToEnter
{
    return ASecretToEnter::named('vpn.key', Credential::of(THE_VALUE_ENTERED));
}

/**
 * What a stack answers entering the tunnel's key with, changed where a case says.
 *
 * @param  array<mixed>         $entered
 * @param  array<mixed>         $changed
 * @return array<string, mixed>
 */
function whatAStackSaysOfASecretEntered(array $entered = [], array $changed = []): array
{
    return ['api_version' => 1, 'kind' => 'settings', 'data' => [
        'rehearsed' => false,
        'settings' => [],
        'secrets' => [
            ['name' => 'vpn.key', 'whose' => ['of' => 'namespace', 'namespace' => 'gluetun'], 'readers' => [['service' => 'gluetun', 'variable' => 'WIREGUARD_PRIVATE_KEY', 'needs' => [], 'met' => true]], 'held' => true, 'from' => 'operator'],
        ],
        'waiting' => [
            ['service' => 'sabnzbd', 'wants' => [['kind' => 'secret', 'secret' => 'usenet.password']]],
        ],
        'entered' => [
            'secret' => 'vpn.key',
            'whose' => ['of' => 'namespace', 'namespace' => 'gluetun'],
            'held' => true,
            'restarts' => ['gluetun'],
            'starts' => ['qbittorrent'],
            'proved' => [],
            'stopped' => [],
            'unstopped' => [],
            ...$entered,
        ],
        ...$changed,
    ]];
}

/** What that answer stands for, as the fake is handed it. */
function theTunnelsKeyAsEntered(): TheSecretAsEntered
{
    return TheSecretAsEntered::said(
        'vpn.key',
        WhoseASettingIs::theNamespaces('gluetun'),
        held: true,
        reaches: WhatTheChangeReaches::said(Services::none(), Services::these(ServiceId::called('gluetun')), Services::these(ServiceId::called('qbittorrent')), TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('sabnzbd'), WhatAServiceWaitsFor::aSecret('usenet.password'))), ''),
        settings: TheServicesSettings::of(TheSettingsRead::these(), TheSecretsRead::these(
            ASecret::read('vpn.key', WhoseASettingIs::theNamespaces('gluetun'), TheServicesReadingIt::these(AServiceReadingIt::of(ServiceId::called('gluetun'), 'WIREGUARD_PRIVATE_KEY', ASettingValue::nothing())), held: true, from: WhereASecretCameFrom::Operator),
        )),
    );
}

/** The adapter, answered with these responses in turn. */
function aKeeperAnswered(MockResponse ...$answered): EnteringASecret
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new SecretKeepers(new PinnedClients(), SequencedEntropy::counting());
}

/** What a stack answers entering a secret it took on with, naming the work. */
function anEntryTakenOn(string $job): MockResponse
{
    return MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'settings-secret', 'job' => $job]]), 202);
}

/** Whose a secret is, folded. */
function whoseTheSecretIsSaid(WhoseASettingIs $whose): string
{
    return $whose->either(
        core: static fn(): TheWordCarriedOut => new TheWordCarriedOut('the core\'s'),
        namespace: static fn(string $namespace): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%s\'s', $namespace)),
        unnamed: static fn(): TheWordCarriedOut => new TheWordCarriedOut('nobody\'s this app can name'),
    )->said;
}

/** Services, folded. */
function theServicesEnteringReached(Services $services): string
{
    $named = [];

    foreach ($services as $service) {
        $named[] = $service->named();
    }

    return implode(',', $named);
}

/**
 * What became of entering a secret, folded.
 *
 * @param WhatBecameOfTheWork<TheSecretAsEntered> $became
 */
function whatEnteringCameTo(WhatBecameOfTheWork $became): string
{
    return $became->either(
        underway: static fn(Job $job): TheWordCarriedOut => new TheWordCarriedOut(sprintf('following %s', $job->shown())),
        answered: static fn(TheSecretAsEntered $entered): TheWordCarriedOut => new TheWordCarriedOut(sprintf(
            '%s|%s|%s|restarts %s|starts %s|%d waiting|%s|%d secrets',
            $entered->secret(),
            whoseTheSecretIsSaid($entered->whose()),
            $entered->isHeld() ? 'held' : 'not held',
            theServicesEnteringReached($entered->reaches()->restarts()),
            theServicesEnteringReached($entered->reaches()->starts()),
            iterator_count($entered->reaches()->leavesWaiting()),
            $entered->reaches()->unrestarted(),
            iterator_count($entered->settings()->secrets()),
        )),
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        refused: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('refused: %s / %s', $why->summary(), WaysOut::of($why))),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->name),
    )->said;
}

/**
 * The refusal a stack answers a secret that already holds a value with.
 *
 * @return array<string, mixed>
 */
function aSecretAlreadyHeld(): array
{
    return ['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => 'SETTING-13',
        'severity' => 'error',
        'state' => 'guided',
        'summary' => 'vpn.key already holds a value',
        'meaning' => 'Entering a secret gives one that is missing and replaces none.',
        'remedies' => [['action' => 'Replace it at the stack\'s terminal']],
    ]];
}

it('comes away from entering a secret with the job the stack named', function (): void {
    $ways = [
        'the fake' => static fn(): EnteringASecret => AStackThatTakesASecret::answering(WhatBecameOfTheWork::noOutcome()),
        'the adapter' => static fn(): EnteringASecret => aKeeperAnswered(anEntryTakenOn(AStackThatTakesASecret::THE_ENTRY)),
    ];

    foreach ($ways as $which => $build) {
        expect(whatEnteringCameTo($build()->enter(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), theTunnelsKey())))
            ->toBe(sprintf('following %s', AStackThatTakesASecret::THE_ENTRY), $which);
    }
});

it('reads what entering it came to: the secret, whose it is, that a value is held, and what it restarted and started, never the value', function (): void {
    $ways = [
        'the fake' => static fn(): EnteringASecret => AStackThatTakesASecret::answering(WhatBecameOfTheWork::answered(theTunnelsKeyAsEntered())),
        'the adapter' => static fn(): EnteringASecret => aKeeperAnswered(MockResponse::make((string) json_encode(whatAStackSaysOfASecretEntered()))),
    ];

    foreach ($ways as $which => $build) {
        $said = whatEnteringCameTo($build()->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named(AStackThatTakesASecret::THE_ENTRY)));

        expect($said)->toBe('vpn.key|gluetun\'s|held|restarts gluetun|starts qbittorrent|1 waiting||1 secrets', $which)
            ->and($said)->not->toContain(THE_VALUE_ENTERED);
    }
});

it('reads what the proofs owed the services it started came to: each proof asked of its service, each service stopped again or left running with why, and why they went unkept', function (): void {
    $finished = MockResponse::make((string) json_encode(whatAStackSaysOfASecretEntered(TheProofsAnActOwed::onTheWire())));

    $said = aKeeperAnswered($finished)->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named('a-job'))->either(
        underway: static fn(): TheWordCarriedOut => new TheWordCarriedOut('underway'),
        answered: static fn(TheSecretAsEntered $entered): TheWordCarriedOut => new TheWordCarriedOut(TheProofsAnActOwed::said($entered->reaches()->proofs())),
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        refused: static fn(): TheWordCarriedOut => new TheWordCarriedOut('refused'),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->name),
    )->said;

    expect($said)->toBe('proved indexes of radarr failed [It answered 502], answers of sonarr passed []; stopped radarr; left running sonarr (The engine did not answer the stop); unasked What the proofs came to could not be written to the record')
        ->and(WhatTheContractAccepts::complaintsAbout('SettingsEnvelope', whatAStackSaysOfASecretEntered(TheProofsAnActOwed::onTheWire())))->toBe([]);
});

it('reads why a restart did not happen in the stack\'s words, and a core secret as the core\'s', function (): void {
    $finished = MockResponse::make((string) json_encode(whatAStackSaysOfASecretEntered(['whose' => ['of' => 'core'], 'restarts' => [], 'starts' => [], 'unrestarted' => ' gluetun is stopped '])));

    expect(whatEnteringCameTo(aKeeperAnswered($finished)->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named('a-job'))))
        ->toBe('vpn.key|the core\'s|held|restarts |starts |1 waiting|gluetun is stopped|1 secrets');
});

it('sends settings-secret with the secret and the value in the body alone, never as a rehearsal, spending the value', function (): void {
    $secret = theTunnelsKey();
    aKeeperAnswered(anEntryTakenOn('a'))->enter(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), $secret);
    [$recorded] = MockClient::global()->getRecordedResponses();
    $request = $recorded->getPendingRequest();

    expect($request->getRequest()->resolveEndpoint())->toBe('/api/actions/settings-secret')
        ->and($request->body()?->all())->toBe(['secret' => 'vpn.key', 'value' => THE_VALUE_ENTERED])
        ->and((string) $request->getUri())->not->toContain(THE_VALUE_ENTERED)
        ->and(fn(): string => $secret->forTheExchange())->toThrow(CredentialIsSpent::class);
});

it('says a job still running is still underway, and one the stack no longer has is ended', function (): void {
    $running = MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => 'settings-secret', 'job' => 'a-job', 'state' => 'running']]), 202);
    $forgotten = MockResponse::make('{"error":"no such job"}', 404);

    expect(whatEnteringCameTo(aKeeperAnswered($running)->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named('a-job'))))->toBe('following a-job')
        ->and(whatEnteringCameTo(aKeeperAnswered($forgotten)->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named('a-job'))))->toBe('ended');
});

it('reads a refusal as the stack\'s own sentence and remedy, whether it refused the asking or the work', function (): void {
    $refused = MockResponse::make((string) json_encode(aSecretAlreadyHeld()), 409);
    $said = 'refused: vpn.key already holds a value / Replace it at the stack\'s terminal';

    expect(whatEnteringCameTo(aKeeperAnswered($refused)->enter(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), theTunnelsKey())))->toBe($said)
        ->and(whatEnteringCameTo(aKeeperAnswered($refused)->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named('a-job'))))->toBe($said)
        ->and(whatEnteringCameTo(AStackThatTakesASecret::sayingAtOnce(WhatBecameOfTheWork::refused(ARefusalInItsWords::said('vpn.key already holds a value', 'Entering a secret gives one that is missing and replaces none.', WhatTheRefusalNamed::nothing(), Remedy::of('Replace it at the stack\'s terminal'))))->enter(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), theTunnelsKey())))->toBe($said);
});

it('comes away with the obstacle where the stack could not be asked or its work read', function (MockResponse $answered, KindOfObstacle $kind): void {
    expect(whatEnteringCameTo(aKeeperAnswered($answered)->enter(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), theTunnelsKey())))->toBe($kind->name)
        ->and(whatEnteringCameTo(aKeeperAnswered($answered)->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named('a-job'))))->toBe($kind->name)
        ->and(whatEnteringCameTo(AStackThatTakesASecret::sayingAtOnce(WhatBecameOfTheWork::met(Obstacle::of($kind)))->enter(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), theTunnelsKey())))->toBe($kind->name);
})->with([
    'a refused session' => [MockResponse::make('{"error":"no"}', 401), KindOfObstacle::CredentialWasRefused],
    'a stack that failed' => [MockResponse::make('{"error":"still asking"}', 500), KindOfObstacle::StackDidNotAnswer],
    'an answer that is not one' => [MockResponse::make('not json at all'), KindOfObstacle::AnswerCouldNotBeRead],
]);

it('reads work that came back unreadable as an answer it could not read', function (array $entered, array $changed): void {
    $finished = MockResponse::make((string) json_encode(whatAStackSaysOfASecretEntered($entered, $changed)));

    expect(whatEnteringCameTo(aKeeperAnswered($finished)->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named('a-job'))))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->name);
})->with([
    'no secret entered at all' => [[], ['entered' => null]],
    'an entry that is a word' => [[], ['entered' => 'vpn.key']],
    'an entry naming no secret' => [['secret' => ' '], []],
    'an entry whose secret is not text' => [['secret' => 7], []],
    'no word on whose it is' => [['whose' => null], []],
    'a namespace owner with no namespace' => [['whose' => ['of' => 'namespace']], []],
    'no word on whether a value is held' => [['held' => null], []],
    'restarts that are a word' => [['restarts' => 'gluetun'], []],
    'a restart named blank' => [['restarts' => [' ']], []],
    'no word on what it starts' => [['starts' => null], []],
    'why nothing restarted, as a number' => [['unrestarted' => 7], []],
    'no word on the proofs it asked' => [['proved' => null], []],
    'a service left running with no reason' => [['unstopped' => [['service' => 'sonarr']]], []],
    'no word on what is still held back' => [[], ['waiting' => null]],
    'a listing beside it that cannot be read' => [[], ['secrets' => [['name' => 'vpn.key']]]],
]);

it('reads an owner this app has no word for as one, with the rest of the work as it came', function (): void {
    $finished = MockResponse::make((string) json_encode(whatAStackSaysOfASecretEntered(['whose' => ['of' => 'plugin']], [])));

    expect(whatEnteringCameTo(aKeeperAnswered($finished)->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named('a-job'))))
        ->toBe('vpn.key|nobody\'s this app can name|held|restarts gluetun|starts qbittorrent|1 waiting||1 secrets');
});

it('the fake spends each value on taking it, and remembers what it took and each handle followed', function (): void {
    $keeping = AStackThatTakesASecret::answering(WhatBecameOfTheWork::noOutcome());
    $secret = theTunnelsKey();
    $keeping->enter(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), $secret);
    $became = $keeping->whatBecameOf(aStackASecretIsEnteredOn(), theSessionASecretIsEnteredWith(), Job::named(AStackThatTakesASecret::THE_ENTRY));

    expect($keeping->taken())->toBe(['vpn.key' => THE_VALUE_ENTERED])
        ->and(fn(): string => $secret->forTheExchange())->toThrow(CredentialIsSpent::class)
        ->and(array_map(static fn(Job $job): string => $job->shown(), $keeping->followed()))->toBe([AStackThatTakesASecret::THE_ENTRY])
        ->and(whatEnteringCameTo($became))->toBe('ended');
});

it('stands in for a stack with payloads the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('SettingsEnvelope', whatAStackSaysOfASecretEntered()))
        ->toBe([], "The entry this suite stands in for a stack with is not one a stack would send.\n")
        ->and(WhatTheContractAccepts::complaintsAbout('ErrorEnvelope', aSecretAlreadyHeld()))
        ->toBe([], "The refusal this suite stands in for a stack with is not one a stack would send.\n");
});

it('reads each step after entering a secret that did not come through, and each guard it moved', function (): void {
    $sent = whatAStackSaysOfASecretEntered(changed: ['unsettled' => AStepLeftUnsettled::onTheWire(), 'guards' => [['service' => 'decline', 'plugin' => 'plugin-decline', 'taken' => true]]]);
    $entered = WhatTheSecretCameTo::in(new Envelope(1, 'settings', $sent['data']));

    expect($entered->followed()->unsettled())->toEqual(AStepLeftUnsettled::steps())
        ->and($entered->followed()->guards())->toHaveCount(1)
        ->and(WhatTheContractAccepts::complaintsAbout('SettingsEnvelope', $sent))->toBe([])
        ->and(static fn(): TheSecretAsEntered => WhatTheSecretCameTo::in(new Envelope(1, 'settings', whatAStackSaysOfASecretEntered(changed: ['unsettled' => 'the routes'])['data'])))
        ->toThrow(SettingsAreUnreadable::class, '`unsettled`');
});
