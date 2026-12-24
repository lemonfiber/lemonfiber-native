<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AKeyForAnApp;
use Modules\Kernel\Api\AKeysName;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheKeysForApps;
use Modules\Kernel\Api\ThePhoneKeys;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAKeyAdmits;
use Modules\Kernel\Api\WhatAKeyIsFor;
use Modules\Kernel\Api\WhereAKeyStands;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\TheKeysAppsHold;
use Modules\Operator\Internal\ViewModels\AKeyAsShown;
use Tests\Support\APhoneThatMints;
use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatKeepsKeys;
use Tests\Support\Fakes\AStackThatKeepsPhoneKeys;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\TheDevicePresses;
use Tests\Support\WhatTheDeviceWouldDraw;

// A key whose scope is a word this app has no word for: shown, and neither
// revoked nor minted from here.

/** A key in a scope this app has no word for, beside one it reads. */
function keysWithAnUnnamedScope(): TheKeysForApps
{
    return TheKeysForApps::of(
        'A purpose is what whoever minted the key said.',
        AKeyForAnApp::listed(AKeysName::of('den'), WhatAKeyAdmits::something(), WhatAKeyIsFor::HomeAssistant, WhereAKeyStands::Active, AMomentAsWritten::of('2026-10-01T09:00:00Z'), AMomentAsWritten::of(''), memberMinted: false),
        AKeyForAnApp::listed(AKeysName::of('reader'), WhatAKeyAdmits::reading(), WhatAKeyIsFor::Something, WhereAKeyStands::Active, AMomentAsWritten::of('2026-10-01T09:00:00Z'), AMomentAsWritten::of(''), memberMinted: false),
    );
}

function theKeysScreenOverAnUnnamedScope(AStackThatKeepsKeys $keeping, ?APhoneThatMints $minting = null): TheKeysAppsHold
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('u', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('e', Fingerprint::CHARACTERS)),
    );
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $minting ??= APhoneThatMints::onAnAndroidPhone();

    $screen = new TheKeysAppsHold(
        $keeping,
        AStackThatKeepsPhoneKeys::listing(ThePhoneKeys::of()),
        $keychain,
        FrozenClock::at(Instant::atEpochSeconds(1_791_710_000)),
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        $minting->minting(),
        $minting->sheet,
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

/** @param array<string, string> $filling */
function anUnnamedScopeLine(string $key, array $filling = []): string
{
    $line = __($key, $filling);

    return is_string($line) ? $line : '';
}

it('shows a key in a scope this app has no word for, says the app must be updated to revoke it, and offers no revoke', function (): void {
    $screen = theKeysScreenOverAnUnnamedScope(AStackThatKeepsKeys::listing(keysWithAnUnnamedScope()));
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect(array_map(static fn(AKeyAsShown $key): bool => $key->mayBeRevoked, $screen->answer()->keys))->toBe([false, true])
        ->and($drawn->said())->toContain('den', anUnnamedScopeLine(TheWordsForSomethingElse::SAID), anUnnamedScopeLine(TheWordsForSomethingElse::NOT_OFFERED), 'reader')
        ->and(array_count_values($drawn->offers())[anUnnamedScopeLine('stacks.keys.revoke')] ?? 0)->toBe(1);
});

it('sends no revoke for a key in a scope this app has no word for, however it is asked', function (): void {
    $keeping = AStackThatKeepsKeys::listing(keysWithAnUnnamedScope());
    $screen = theKeysScreenOverAnUnnamedScope($keeping);

    $screen->askToRevoke(0);
    $asked = $screen->revoking;
    $screen->revoking = 'den';
    $screen->revoke();

    expect($asked)->toBeNull()
        ->and($keeping->revoked())->toBe([]);
});

it('still revokes the key beside it, once confirmed', function (): void {
    $keeping = AStackThatKeepsKeys::listing(keysWithAnUnnamedScope());
    $screen = theKeysScreenOverAnUnnamedScope($keeping);

    TheDevicePresses::on($screen, anUnnamedScopeLine('stacks.keys.revoke_named', ['name' => 'reader']));
    TheDevicePresses::on($screen, anUnnamedScopeLine('stacks.keys.revoke_named', ['name' => 'reader']));
    $screen->revoke();

    expect($keeping->revoked())->toBe(['reader']);
});

it('offers no scope or purpose this app has no word for when making a key, and mints none asked for in one', function (string $field): void {
    $minting = APhoneThatMints::onAnAndroidPhone();
    $screen = theKeysScreenOverAnUnnamedScope(AStackThatKeepsKeys::listing(keysWithAnUnnamedScope()), $minting);
    $screen->startMinting();
    $screen->mintName = 'Home Assistant';
    $screen->password = implode(' ', ['the', 'operator', 'phrase']);
    $screen->mintAdmits = $field === 'mintAdmits' ? TheWordsForSomethingElse::WORD : $screen->mintAdmits;
    $screen->mintFor = $field === 'mintFor' ? TheWordsForSomethingElse::WORD : $screen->mintFor;

    $mayMint = $screen->mayMint();
    $screen->mint();

    expect($screen->whatAKeyMayAdmit())->not->toContain(TheWordsForSomethingElse::WORD)
        ->and($screen->whatAKeyMayBeFor())->not->toContain(TheWordsForSomethingElse::WORD)
        ->and($mayMint)->toBeFalse()
        ->and($minting->stack->claimed())->toBe([]);
})->with(['the scope' => ['mintAdmits'], 'the purpose' => ['mintFor']]);

it('chooses no scope or purpose this app has no word for when one is tapped', function (): void {
    $screen = theKeysScreenOverAnUnnamedScope(AStackThatKeepsKeys::listing(keysWithAnUnnamedScope()));
    $screen->startMinting();

    $screen->admitting(TheWordsForSomethingElse::WORD);
    $screen->meantFor(TheWordsForSomethingElse::WORD);

    expect($screen->mintAdmits)->not->toBe(TheWordsForSomethingElse::WORD)
        ->and($screen->mintFor)->not->toBe(TheWordsForSomethingElse::WORD);
});
