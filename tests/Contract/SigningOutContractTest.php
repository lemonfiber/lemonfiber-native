<?php

declare(strict_types=1);

use Lemonfiber\Sdk\Contract\Api;
use Lemonfiber\Sdk\Exception\CertificateWasRefused;
use Lemonfiber\Sdk\Exception\Unreachable;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\SigningOut;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\WhatSigningOutCameTo;
use Modules\Sdk\Api\Departures;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\AStackToSignOutOf;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** A stack to sign out of, reachable and pinned so the adapter will build a client. */
function aStackToLeave(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
}

/** The session signed out of. */
function theSessionLeft(): Session
{
    return Session::of('a-session-not-a-secret');
}

/** The adapter, with the far end answering as `$answered`. */
function anAdapterSigningOut(MockResponse $answered): SigningOut
{
    MockClient::destroyGlobal();
    MockClient::global([$answered]);

    return new Departures(new PinnedClients());
}

/**
 * What the stack sends where it signed out, ending a session or none.
 *
 * @return array<string, mixed>
 */
function whatASignOutSends(bool $ended): array
{
    return ['api_version' => 1, 'kind' => 'signed-out', 'data' => ['ended' => $ended]];
}

/**
 * What the stack sends where it turns a request away for a session it does not admit.
 *
 * @return array<string, mixed>
 */
function aSessionTheStackDoesNotAdmit(): array
{
    return ['api_version' => 1, 'kind' => 'error', 'data' => [
        'code' => 'ADMIT-4',
        'severity' => 'error',
        'state' => 'actionable',
        'summary' => 'This session is not admitted.',
        'meaning' => 'Nothing this request carried is a session the stack holds.',
        'remedies' => [['action' => 'Sign in again']],
    ]];
}

/** A refusal the stack answers with, under that status. */
function aRefusalOfSigningOut(int $status): MockResponse
{
    return MockResponse::make(aSessionTheStackDoesNotAdmit(), $status);
}

it('says the stack heard a sign-out wherever it answered the request', function (MockResponse $answered): void {
    foreach (['the fake' => AStackToSignOutOf::hearing(), 'the adapter' => anAdapterSigningOut($answered)] as $which => $signing) {
        expect($signing->signOut(aStackToLeave(), theSessionLeft()))->toBe(WhatSigningOutCameTo::Heard, $which);
    }
})->with([
    'a session ended' => [MockResponse::make(whatASignOutSends(ended: true))],
    'none ended' => [MockResponse::make(whatASignOutSends(ended: false))],
    'a session it does not admit' => [aRefusalOfSigningOut(401)],
    'a sign-out it declines' => [aRefusalOfSigningOut(403)],
    'a path it does not know' => [aRefusalOfSigningOut(404)],
]);

it('says the stack did not hear a sign-out wherever nothing that could end the session answered', function (MockResponse $answered): void {
    foreach (['the fake' => AStackToSignOutOf::unreachable(), 'the adapter' => anAdapterSigningOut($answered)] as $which => $signing) {
        expect($signing->signOut(aStackToLeave(), theSessionLeft()))->toBe(WhatSigningOutCameTo::Unheard, $which);
    }
})->with([
    'no connection' => [MockResponse::make()->throw(static fn(): Unreachable => Unreachable::whenAsking('/api/session', 'Connection refused'))],
    'another machine' => [MockResponse::make()->throw(static fn(): CertificateWasRefused => CertificateWasRefused::whenAsking('/api/session', str_repeat('c', 64), str_repeat('b', 64)))],
    'a stack that failed' => [MockResponse::make('{"error":"gone"}', 500)],
    'a stack too busy' => [MockResponse::make('{"error":"busy"}', 503)],
    'a stack counting attempts' => [MockResponse::make('{"error":"wait"}', 429)],
    'an answer it cannot read' => [MockResponse::make('not an envelope')],
]);

it('ends the session it was handed, at the session door, once', function (): void {
    MockClient::destroyGlobal();
    $mock = MockClient::global([MockResponse::make(whatASignOutSends(ended: true))]);

    new Departures(new PinnedClients())->signOut(aStackToLeave(), theSessionLeft());
    $sent = $mock->getLastPendingRequest();

    expect($sent?->getMethod())->toBe(Method::DELETE)
        ->and($sent?->getUri()->getPath())->toBe('/api/session')
        ->and($sent?->headers()->get(Api::TOKEN_HEADER))->toBe('a-session-not-a-secret');
    $mock->assertSentCount(1);
});

it('asks the fake to end the session it was handed', function (): void {
    $signing = AStackToSignOutOf::hearing();

    $signing->signOut(aStackToLeave(), theSessionLeft());

    expect($signing->ended())->toBe(['a-session-not-a-secret']);
});

it('stands in for a stack with payloads the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('SignedOutEnvelope', whatASignOutSends(ended: true)))
        ->toBe([], "The payload this suite stands in for a stack with is not one a stack would send.\n")
        ->and(WhatTheContractAccepts::complaintsAbout('ErrorEnvelope', aSessionTheStackDoesNotAdmit()))
        ->toBe([], "The refusal this suite stands in for a stack with is not one a stack would send.\n");
});
