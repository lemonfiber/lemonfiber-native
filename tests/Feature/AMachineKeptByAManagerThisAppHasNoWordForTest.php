<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowItIsHosted;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\Unattended;
use Modules\Kernel\Api\WhatKeepsItRunning;
use Modules\Kernel\Api\WhatRunsUnattended;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\WhatKeepsRunningHere;
use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatHosts;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

// A machine whose manager is a word this app has no word for: its commands
// shown, and none handed over or taken back from here.

function theHostingScreenOverAnUnnamedManager(AStackThatHosts $hosting): WhatKeepsRunningHere
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('h', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('a', Fingerprint::CHARACTERS)),
    );
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());

    $screen = new WhatKeepsRunningHere($hosting, $keychain, AStackThatSupervises::withNothingRunning(), AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), FrozenClock::at(Instant::atEpochSeconds(1_790_150_000)));
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

it('shows the commands of a machine kept by a manager this app has no word for, says the app must be updated, and hands nothing over', function (): void {
    $stack = AStackThatHosts::with(WhatRunsUnattended::keptBy(
        WhatKeepsItRunning::Something,
        Unattended::called('watch', 'lemonfiber watch', 'stops the stack if the data location disappears', HowItIsHosted::NotHosted),
    ));
    $screen = theHostingScreenOverAnUnnamedManager($stack);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    $screen->wouldInstall('watch');
    $screen->agree();
    $screen->wouldRemove('watch');
    $screen->agree();

    expect($screen->answer()->handsOver)->toBeFalse()
        ->and($drawn->said())->toContain('watch', __(TheWordsForSomethingElse::SAID), __(TheWordsForSomethingElse::NOT_OFFERED))
        ->and($screen->asking)->toBeNull()
        ->and($stack->told())->toBe([]);
});

it('says nothing of updating on a machine kept by a manager it reads', function (): void {
    $screen = theHostingScreenOverAnUnnamedManager(AStackThatHosts::with(WhatRunsUnattended::keptBy(WhatKeepsItRunning::Systemd)));

    expect($screen->answer()->notOffered)->toBe('')
        ->and($screen->answer()->handsOver)->toBeTrue();
});
