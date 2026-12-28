<?php

declare(strict_types=1);

use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AGrantChange;
use Modules\Kernel\Api\AGrantChangeAgreed;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ChangingACredentialGrant;
use Modules\Kernel\Api\ChangingAGrant;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\WhatAGrantChangeCameTo;
use Modules\Kernel\Api\WhatAnEndLeaves;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Sdk\Api\GrantChangers;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Tests\Support\Fakes\AStackThatChangesGrants;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WaysOut;
use Tests\Support\WhatTheContractAccepts;

function aStackWhoseGrantIsEnded(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('g', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('c', Fingerprint::CHARACTERS)),
    );
}

function theSessionAGrantIsEndedWith(): Session
{
    return Session::of('a-session-not-a-secret');
}

/** The grant of Plex's token to Tdarr, as this app holds it. */
function thePlexTokensGrant(): ACredentialGrant
{
    return ACredentialGrant::of(APluginId::called('tdarr'), 'plex.token', ServiceId::called('plex'), 'library-scan', AMomentAsWritten::inSeconds(''));
}

/**
 * What a stack answers ending that grant with, read or ended, with one change made to the revoke.
 *
 * @param  array<mixed>         $revoked
 * @return array<string, mixed>
 */
function whatAStackSaysOfEndingAGrant(array $revoked = []): array
{
    return ['api_version' => 1, 'kind' => 'credentials', 'data' => [
        'rehearsed' => false,
        'held' => [],
        'grants' => [thePlexTokensGrantOnTheWire('granted')],
        'protection' => ['summary' => 'Plain files', 'against' => [], 'not_against' => []],
        'revoked' => [
            'agreement' => 'credentials-revoke:tdarr:plex.token:3',
            'ended' => false,
            'grant' => thePlexTokensGrantOnTheWire('granted'),
            'held' => true,
            'restarts' => ['tdarr'],
            'rotate' => 'lemonfiber credentials --rotate plex.token',
            ...$revoked,
        ],
    ]];
}

/**
 * What a stack answers giving the waiting grant with, read or given, with one change made to it.
 *
 * @param  array<mixed>         $granted
 * @return array<string, mixed>
 */
function whatAStackSaysOfGivingAGrant(array $granted = []): array
{
    return ['api_version' => 1, 'kind' => 'credentials', 'data' => [
        'rehearsed' => false,
        'held' => [],
        'grants' => [thePlexTokensGrantOnTheWire('waiting')],
        'protection' => ['summary' => 'Plain files', 'against' => [], 'not_against' => []],
        'granted' => [
            'agreement' => 'credentials-grant:tdarr:plex.token:3',
            'given' => false,
            'grant' => thePlexTokensGrantOnTheWire('waiting'),
            'restarts' => ['tdarr'],
            ...$granted,
        ],
    ]];
}

/**
 * The grant of Plex's token to Tdarr as the stack lists it, standing as that says.
 *
 * @return array<string, mixed>
 */
function thePlexTokensGrantOnTheWire(string $state): array
{
    return ['plugin' => 'tdarr', 'credential' => 'plex.token', 'owner' => 'service', 'of' => 'plex', 'for' => 'library-scan', 'at' => 1_761_321_600, 'asks' => 'tdarr', 'state' => $state];
}

/**
 * What a stack refuses ending a grant it does not hold with.
 *
 * @return array<string, mixed>
 */
function aGrantThatIsNotHeld(): array
{
    return ['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => 'PLUGIN-47',
        'severity' => 'error',
        'state' => 'guided',
        'summary' => 'tdarr holds no grant of plex.token',
        'meaning' => 'It holds jellyfin.key.',
        'remedies' => [['action' => 'Read the credentials again']],
    ]];
}

function anEnderAnswered(MockResponse ...$answered): ChangingACredentialGrant
{
    MockClient::destroyGlobal();
    MockClient::global($answered);

    return new GrantChangers(new PinnedClients(), SequencedEntropy::counting());
}

function aChangeTakenOn(string $job, ChangingAGrant $how = ChangingAGrant::Revoke): MockResponse
{
    return MockResponse::make((string) json_encode(['api_version' => 1, 'kind' => 'job', 'data' => ['action' => $how->asked(), 'job' => $job]]), 202);
}

/** @param WhatBecameOfTheWork<WhatAGrantChangeCameTo> $became */
function whatEndingTheGrantCameTo(WhatBecameOfTheWork $became): string
{
    return $became->either(
        underway: static fn(Job $job): TheWordCarriedOut => new TheWordCarriedOut(sprintf('following %s', $job->shown())),
        answered: static function (WhatAGrantChangeCameTo $came): TheWordCarriedOut {
            $change = $came->change();
            $restarts = [];

            foreach ($change->restarts() as $service) {
                $restarts[] = $service->named();
            }

            return new TheWordCarriedOut(sprintf(
                '%s %s %s %s:%s [%s] %s | %s | %d grants',
                $change->how()->value,
                $change->wasDone() ? 'done' : 'read',
                $change->agreement(),
                $change->grant()->plugin()->named(),
                $change->grant()->credential(),
                implode(',', $restarts),
                $change->unrestarted(),
                $change->leaves()->mayStillHold() ? $change->leaves()->rotate() : 'nothing held',
                count($came->held()->grants()),
            ));
        },
        ended: static fn(): TheWordCarriedOut => new TheWordCarriedOut('ended'),
        refused: static fn(ARefusalInItsWords $why): TheWordCarriedOut => new TheWordCarriedOut(sprintf('refused: %s / %s', $why->summary(), WaysOut::of($why))),
        met: static fn(Obstacle $why): TheWordCarriedOut => new TheWordCarriedOut($why->kind()->name),
    )->said;
}

function theYesToEndingThePlexTokensGrant(): AGrantChangeAgreed
{
    return AGrantChangeAgreed::after(AGrantChange::read(ChangingAGrant::Revoke, 'credentials-revoke:tdarr:plex.token:3', thePlexTokensGrant(), Services::these(ServiceId::called('tdarr')), WhatAnEndLeaves::nothing()), ChangingAGrant::Revoke, thePlexTokensGrant());
}

function theYesToGivingThePlexTokensGrant(): AGrantChangeAgreed
{
    return AGrantChangeAgreed::after(AGrantChange::read(ChangingAGrant::Give, 'credentials-grant:tdarr:plex.token:3', thePlexTokensGrant(), Services::these(ServiceId::called('tdarr')), WhatAnEndLeaves::nothing()), ChangingAGrant::Give, thePlexTokensGrant());
}

/**
 * Where a recorded request went and what it carried.
 *
 * @return array<mixed>
 */
function whatWasSentAboutAGrant(Response $recorded): array
{
    $body = $recorded->getPendingRequest()->body()?->all();

    return ['to' => $recorded->getPendingRequest()->getRequest()->resolveEndpoint(), ...(is_array($body) ? $body : [])];
}

it('reads ending a grant with no offer, and the yes carries the offer that reading named', function (): void {
    $enders = anEnderAnswered(aChangeTakenOn('a'), aChangeTakenOn('b'));

    expect(whatEndingTheGrantCameTo($enders->read(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), ChangingAGrant::Revoke, thePlexTokensGrant())))->toBe('following a')
        ->and(whatEndingTheGrantCameTo($enders->change(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), theYesToEndingThePlexTokensGrant())))->toBe('following b');

    [$read, $yes] = array_map(whatWasSentAboutAGrant(...), MockClient::global()->getRecordedResponses());

    expect($read)->toMatchArray(['to' => '/api/actions/credentials-revoke', 'plugin' => 'tdarr', 'credential' => 'plex.token'])
        ->and($read['offer'] ?? null)->toBeNull()
        ->and($read['dry_run'] ?? false)->toBeFalse()
        ->and($yes)->toMatchArray(['to' => '/api/actions/credentials-revoke', 'plugin' => 'tdarr', 'credential' => 'plex.token', 'offer' => 'credentials-revoke:tdarr:plex.token:3']);
});

it('reads giving a waiting grant with no offer, and the yes carries the offer that reading named, by name', function (): void {
    $givers = anEnderAnswered(aChangeTakenOn('a', ChangingAGrant::Give), aChangeTakenOn('b', ChangingAGrant::Give));

    expect(whatEndingTheGrantCameTo($givers->read(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), ChangingAGrant::Give, thePlexTokensGrant())))->toBe('following a')
        ->and(whatEndingTheGrantCameTo($givers->change(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), theYesToGivingThePlexTokensGrant())))->toBe('following b');

    [$read, $yes] = array_map(whatWasSentAboutAGrant(...), MockClient::global()->getRecordedResponses());

    expect($read)->toMatchArray(['to' => '/api/actions/credentials-grant', 'plugin' => 'tdarr', 'credential' => 'plex.token'])
        ->and($read['offer'] ?? null)->toBeNull()
        ->and($yes)->toMatchArray(['to' => '/api/actions/credentials-grant', 'plugin' => 'tdarr', 'credential' => 'plex.token', 'offer' => 'credentials-grant:tdarr:plex.token:3']);
});

it('reads what giving came to: the reading, and the grant given, leaving nothing held', function (): void {
    $read = MockResponse::make((string) json_encode(whatAStackSaysOfGivingAGrant()));
    $given = MockResponse::make((string) json_encode(whatAStackSaysOfGivingAGrant(['given' => true, 'unrestarted' => 'It was stopped'])));

    expect(whatEndingTheGrantCameTo(anEnderAnswered($read)->whatBecameOf(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), Job::named('a'), ChangingAGrant::Give)))
        ->toBe('credentials-grant read credentials-grant:tdarr:plex.token:3 tdarr:plex.token [tdarr]  | nothing held | 1 grants')
        ->and(whatEndingTheGrantCameTo(anEnderAnswered($given)->whatBecameOf(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), Job::named('b'), ChangingAGrant::Give)))
        ->toBe('credentials-grant done credentials-grant:tdarr:plex.token:3 tdarr:plex.token [tdarr] It was stopped | nothing held | 1 grants')
        ->and(whatEndingTheGrantCameTo(anEnderAnswered(MockResponse::make((string) json_encode(whatAStackSaysOfEndingAGrant())))->whatBecameOf(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), Job::named('c'), ChangingAGrant::Give)))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->name);
});

it('reads what the work came to: the reading, and the grant ended with why its services did not restart', function (): void {
    $read = MockResponse::make((string) json_encode(whatAStackSaysOfEndingAGrant()));
    $ended = MockResponse::make((string) json_encode(whatAStackSaysOfEndingAGrant(['ended' => true, 'unrestarted' => 'It was stopped'])));

    expect(whatEndingTheGrantCameTo(anEnderAnswered($read)->whatBecameOf(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), Job::named('a'), ChangingAGrant::Revoke)))
        ->toBe('credentials-revoke read credentials-revoke:tdarr:plex.token:3 tdarr:plex.token [tdarr]  | lemonfiber credentials --rotate plex.token | 1 grants')
        ->and(whatEndingTheGrantCameTo(anEnderAnswered($ended)->whatBecameOf(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), Job::named('b'), ChangingAGrant::Revoke)))
        ->toBe('credentials-revoke done credentials-revoke:tdarr:plex.token:3 tdarr:plex.token [tdarr] It was stopped | lemonfiber credentials --rotate plex.token | 1 grants');
});

it('reads the stack refusing a grant it does not hold in its own words, and a job it no longer has as ended', function (): void {
    $refused = MockResponse::make((string) json_encode(aGrantThatIsNotHeld()), 400);

    expect(whatEndingTheGrantCameTo(anEnderAnswered($refused)->change(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), theYesToEndingThePlexTokensGrant())))
        ->toBe('refused: tdarr holds no grant of plex.token / Read the credentials again')
        ->and(whatEndingTheGrantCameTo(anEnderAnswered(MockResponse::make('{"error":"no such job"}', 404))->whatBecameOf(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), Job::named('a'), ChangingAGrant::Revoke)))
        ->toBe('ended');
});

it('reads work that came back unreadable as an answer it could not read', function (array $revoked): void {
    $finished = MockResponse::make((string) json_encode(whatAStackSaysOfEndingAGrant($revoked)));

    expect(whatEndingTheGrantCameTo(anEnderAnswered($finished)->whatBecameOf(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), Job::named('a'), ChangingAGrant::Revoke)))
        ->toBe(KindOfObstacle::AnswerCouldNotBeRead->name);
})->with([
    'no word on whether it ended' => [['ended' => 'perhaps']],
    'no word on whether a copy is held' => [['held' => null]],
    'a grant of nothing' => [['grant' => [...thePlexTokensGrantOnTheWire('granted'), 'credential' => ' ']]],
    'a restart named blank' => [['restarts' => [' ']]],
    'no word of the grant at all' => [['agreement' => null]],
]);

it('the fake remembers each reading, each yes and each handle followed', function (): void {
    $ending = AStackThatChangesGrants::answering(WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome());
    $ending->read(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), ChangingAGrant::Revoke, thePlexTokensGrant());
    $ending->change(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), theYesToEndingThePlexTokensGrant());
    $became = $ending->whatBecameOf(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), Job::named(AStackThatChangesGrants::THE_END), ChangingAGrant::Revoke);

    expect($ending->asked())->toBe(['read:credentials-revoke:tdarr:plex.token', 'credentials-revoke:tdarr:plex.token:credentials-revoke:tdarr:plex.token:3', sprintf('after:credentials-revoke:%s', AStackThatChangesGrants::THE_END)])
        ->and(whatEndingTheGrantCameTo($became))->toBe('ended');
});

it('stands in for a stack with payloads the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('CredentialsEnvelope', whatAStackSaysOfEndingAGrant()))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('CredentialsEnvelope', whatAStackSaysOfEndingAGrant(['ended' => true, 'unrestarted' => 'It was stopped'])))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('CredentialsEnvelope', whatAStackSaysOfGivingAGrant()))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('CredentialsEnvelope', whatAStackSaysOfGivingAGrant(['given' => true])))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('ErrorEnvelope', aGrantThatIsNotHeld()))->toBe([]);
});

it('reads work whose grant stands in a word this app has no word for as read, its grant standing as something', function (): void {
    $finished = MockResponse::make((string) json_encode(whatAStackSaysOfEndingAGrant(['grant' => [...thePlexTokensGrantOnTheWire('granted'), 'state' => 'perhaps']])));

    expect(whatEndingTheGrantCameTo(anEnderAnswered($finished)->whatBecameOf(aStackWhoseGrantIsEnded(), theSessionAGrantIsEndedWith(), Job::named('a'), ChangingAGrant::Revoke)))
        ->not->toBe(KindOfObstacle::AnswerCouldNotBeRead->name);
});
