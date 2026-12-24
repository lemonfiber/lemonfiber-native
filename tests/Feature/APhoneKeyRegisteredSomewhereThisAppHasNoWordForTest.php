<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AKeysName;
use Modules\Kernel\Api\AKeyToMint;
use Modules\Kernel\Api\Credential;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAKeyAdmits;
use Modules\Kernel\Api\WhatAKeyIsFor;
use Modules\Operator\Internal\MintsFromThisPhone;
use Modules\Operator\Internal\ViewModels\WhatMintingShows;
use Modules\Sdk\Api\KeyMinters;
use Modules\Sdk\Api\PinnedClients;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Tests\Support\Fakes\ACodeOfWhatItWasGiven;
use Tests\Support\Fakes\APhoneKeyInMemory;
use Tests\Support\Fakes\AStackThatInvites;
use Tests\Support\Fakes\AStackThatMintsKeys;
use Tests\Support\Fakes\PhoneKeysNamesKeptInMemory;
use Tests\Support\WhatTheContractAccepts;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

/** Named for this file: the root suites share one namespace (G10). */
function aStackAPhoneKeyIsRegisteredOn(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('p', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('c', Fingerprint::CHARACTERS)),
    );
}

/**
 * A stack answering the registration of this phone's key with where it lives.
 *
 * @return array<string, mixed>
 */
function aPhoneKeyRegisteredLivingIn(string $backing): array
{
    return ['api_version' => 1, 'kind' => 'device-key', 'data' => [
        'name' => 'Galaxy A51 · 7f3a',
        'fingerprint' => str_repeat('a', 64),
        'backing' => $backing,
        'app' => sprintf('android:app.lemonfiber.companion@%s', str_repeat('5a', 32)),
        'registered' => AStackThatMintsKeys::REGISTERED,
    ]];
}

/**
 * A stack answering the challenge a mint signs.
 *
 * @return array<string, mixed>
 */
function aChallengeToMintWith(): array
{
    return ['api_version' => 1, 'kind' => 'device-challenge', 'data' => ['challenge' => AStackThatMintsKeys::CHALLENGE, 'expires' => 1_791_925_260]];
}

/**
 * A stack answering the mint with the claim it made.
 *
 * @return array<string, mixed>
 */
function aKeyClaimMinted(): array
{
    return ['api_version' => 1, 'kind' => 'key-claim', 'data' => ['name' => 'Home Assistant', 'scope' => 'read', 'purpose' => 'home-assistant', 'link' => AStackThatMintsKeys::LINK, 'lapses' => AStackThatMintsKeys::LAPSES]];
}

it('makes no key with a phone key the stack registered somewhere this app has no word for, says to update instead, and keeps nothing of it', function (): void {
    MockClient::destroyGlobal();
    $sent = MockClient::global([
        MockResponse::make(aPhoneKeyRegisteredLivingIn('software')),
        MockResponse::make(aChallengeToMintWith()),
    ]);
    $phone = APhoneKeyInMemory::onAnAndroidPhone();
    $names = PhoneKeysNamesKeptInMemory::working();
    $stack = aStackAPhoneKeyIsRegisteredOn();
    $minting = new MintsFromThisPhone($phone, $names, new KeyMinters(new PinnedClients()), AStackThatInvites::answering(), ACodeOfWhatItWasGiven::working());

    $shown = $minting->mint(
        $stack,
        Session::of('a-session-not-a-secret'),
        AKeyToMint::of(AKeysName::of('Home Assistant'), WhatAKeyAdmits::reading(), WhatAKeyIsFor::HomeAssistant),
        Credential::of(implode(' ', ['the', 'operator', 'phrase'])),
        Instant::atEpochSeconds(1_791_925_200),
        static fn(Obstacle $why): WhatMintingShows => new WhatMintingShows(claim: null, refused: null, met: null, said: $why->kind()->value),
    );

    expect($shown->said)->toBe(TheWordsForSomethingElse::NOT_OFFERED)
        ->and($shown->claim)->toBeNull()
        ->and($sent->getRecordedResponses())->toHaveCount(1)
        ->and($phone->keepsAnythingOf($stack->id()))->toBeFalse()
        ->and($names->keepsAnythingOf($stack->id()))->toBeFalse()
        ->and($minting->thisPhonesKey($stack->id()))->toBeNull();
});

it('goes on to make the key with a phone key the stack registered on this phone', function (): void {
    MockClient::destroyGlobal();
    $sent = MockClient::global([
        MockResponse::make(aPhoneKeyRegisteredLivingIn('tee')),
        MockResponse::make(aChallengeToMintWith()),
        MockResponse::make(aKeyClaimMinted()),
    ]);
    $phone = APhoneKeyInMemory::onAnAndroidPhone();
    $names = PhoneKeysNamesKeptInMemory::working();
    $stack = aStackAPhoneKeyIsRegisteredOn();
    $minting = new MintsFromThisPhone($phone, $names, new KeyMinters(new PinnedClients()), AStackThatInvites::answering(), ACodeOfWhatItWasGiven::working());

    $shown = $minting->mint(
        $stack,
        Session::of('a-session-not-a-secret'),
        AKeyToMint::of(AKeysName::of('Home Assistant'), WhatAKeyAdmits::reading(), WhatAKeyIsFor::HomeAssistant),
        Credential::of(implode(' ', ['the', 'operator', 'phrase'])),
        Instant::atEpochSeconds(1_791_925_200),
        static fn(Obstacle $why): WhatMintingShows => new WhatMintingShows(claim: null, refused: null, met: null, said: $why->kind()->value),
    );

    expect($shown->said)->toBeNull()
        ->and($shown->claim?->link)->toBe(AStackThatMintsKeys::LINK)
        ->and($sent->getRecordedResponses())->toHaveCount(3)
        ->and($phone->keepsAnythingOf($stack->id()))->toBeTrue()
        ->and($minting->thisPhonesKey($stack->id())?->shown())->toBe('Galaxy A51 · 7f3a');
});

it('stands in for a stack with payloads the contract would accept', function (): void {
    expect(WhatTheContractAccepts::complaintsAbout('DeviceKeyEnvelope', aPhoneKeyRegisteredLivingIn('tee')))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('DeviceChallengeEnvelope', aChallengeToMintWith()))->toBe([])
        ->and(WhatTheContractAccepts::complaintsAbout('KeyClaimEnvelope', aKeyClaimMinted()))->toBe([]);
});
