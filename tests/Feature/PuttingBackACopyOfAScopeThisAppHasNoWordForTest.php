<?php

declare(strict_types=1);

use Modules\Kernel\Api\ACopy;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowPuttingItBackIsGoing;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\NotAWordToSend;
use Modules\Kernel\Api\ScopeOfACopy;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\Underway;
use Modules\Kernel\Api\WhatACopyHolds;
use Modules\Kernel\Api\WhatPuttingItBackWouldDo;
use Modules\Kernel\Api\WhatWroteACopy;
use Modules\Kernel\Api\WhereTheDataGoes;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\PuttingACopyBack;
use Modules\Sdk\Api\PinnedClients;
use Modules\Sdk\Api\Restorers;
use Saloon\Http\Faking\MockClient;
use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\ACaptureInMemory;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatCopies;
use Tests\Support\Fakes\AStackThatPutsCopiesBack;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\SequencedEntropy;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

// A copy whose scope is a word this app has no word for: listed, and not put
// back from here.

function thePuttingBackScreenOver(AStackThatPutsCopiesBack $puttingBack): PuttingACopyBack
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('p', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('c', Fingerprint::CHARACTERS)),
    );
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $clock = FrozenClock::at(Instant::atEpochSeconds(1_790_305_200));
    $listening = AroundThePhone::listening(clock: $clock, capture: ACaptureInMemory::inFront(), copying: AStackThatCopies::copyingNothing());
    $screen = new PuttingACopyBack($puttingBack, $keychain, AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), $listening, $clock, AJobThatSays::nothing());
    $screen->setParams(['stack' => $stack->id()->stored(), 'about' => 'lemonfiber-20260924-0300-full']);

    return $screen;
}

function aListingOfACopyScoped(ScopeOfACopy $scope): WhatPuttingItBackWouldDo
{
    return WhatPuttingItBackWouldDo::listed(
        ACopy::named('lemonfiber-20260924-0300-full'),
        'restore-the-whole-stack-0.9.0',
        $scope,
        WhatWroteACopy::of('0.9.0', AMomentAsWritten::byTheStack(1_790_218_800)),
        WhatACopyHolds::these('lemonfiber configuration'),
        older: false,
        data: WhereTheDataGoes::whereItWas(),
    );
}

it('lists a copy of a scope this app has no word for, says the app must be updated to put it back, and sends no yes', function (): void {
    $puttingBack = AStackThatPutsCopiesBack::listing(aListingOfACopyScoped(ScopeOfACopy::something()), HowPuttingItBackIsGoing::stillRunning());
    $screen = thePuttingBackScreenOver($puttingBack);
    $screen->answer();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    $screen->agree();

    expect(implode("\n", $drawn->said()))->toContain(__(TheWordsForSomethingElse::SAID), __(TheWordsForSomethingElse::NOT_OFFERED), 'lemonfiber configuration')
        ->and($drawn->offers())->not->toContain(__('stacks.put_back.put_it_back'))
        ->and($screen->wasAgreedTo())->toBeFalse()
        ->and($puttingBack->agreed())->toBe([]);
});

it('puts back a copy of a scope it reads, from the same screen', function (): void {
    $puttingBack = AStackThatPutsCopiesBack::listing(aListingOfACopyScoped(ScopeOfACopy::theWholeStack()), HowPuttingItBackIsGoing::stillRunning());
    $screen = thePuttingBackScreenOver($puttingBack);
    $screen->answer();

    expect(WhatTheDeviceWouldDraw::by($screen)->offers())->toContain(__('stacks.put_back.put_it_back'));

    $screen->agree();

    expect($puttingBack->agreed())->toHaveCount(1);
});

it('sends no yes to a listing of a scope this app has no word for, however the adapter is asked', function (): void {
    MockClient::destroyGlobal();
    $sent = MockClient::global([]);
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('r', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('c', Fingerprint::CHARACTERS)),
    );

    expect(static fn(): Underway => new Restorers(new PinnedClients(), SequencedEntropy::counting())->putBack($stack, Session::of('a-session-not-a-secret'), aListingOfACopyScoped(ScopeOfACopy::something())))
        ->toThrow(NotAWordToSend::class, 'scope')
        ->and($sent->getRecordedResponses())->toBe([]);

    MockClient::destroyGlobal();
});
