<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AnOffer;
use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\AServiceReadingIt;
use Modules\Kernel\Api\AServiceWaiting;
use Modules\Kernel\Api\ASetting;
use Modules\Kernel\Api\ASettingChange;
use Modules\Kernel\Api\ASettingValue;
use Modules\Kernel\Api\EnteringASecret;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheSecretAsEntered;
use Modules\Kernel\Api\TheSecretsRead;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\TheServicesReadingIt;
use Modules\Kernel\Api\TheServicesSettings;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheSettingAsChanged;
use Modules\Kernel\Api\TheSettingsRead;
use Modules\Kernel\Api\WhatAProofCameTo;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheChangeReaches;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Kernel\Api\WhatTheSettingRunDid;
use Modules\Kernel\Api\Whose;
use Modules\Kernel\Api\WhoseASettingIs;
use Modules\Operator\Internal\Screens\WhatThisServiceWaitsFor;
use Tests\Support\AroundThePhone;
use Tests\Support\ASettingChangeAsReported;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatTakesASecret;
use Tests\Support\Fakes\AStackThatTunesItsSettings;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

/** The machine the arr services wait on. */
function theMachineTheArrsWaitOn(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
}

/** The indexer key the arr services read, which holds nothing yet. */
function theIndexerKeyTheArrsRead(): ASetting
{
    return ASetting::read('indexer.url', WhoseASettingIs::theNamespaces('arr'), TheServicesReadingIt::these(AServiceReadingIt::of(ServiceId::called('sonarr'), 'INDEXER_URL', ASettingValue::nothing())), ASettingValue::nothing());
}

/** The arr services held back on the indexer's address and its key. */
function theArrsWaiting(): TheServicesSettings
{
    return TheServicesSettings::of(TheSettingsRead::these(theIndexerKeyTheArrsRead()), TheSecretsRead::these())
        ->holdingBack(TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('sonarr'), WhatAServiceWaitsFor::aSetting('indexer.url'), WhatAServiceWaitsFor::aSecret('indexer.key'))));
}

/** A proof asked of a service an act started, as the stack said it came to. */
function aProofAskedOf(string $service, string $establishes, WhatAProofCameTo $cameTo): AProof
{
    return AProof::of(sprintf('%s-proof', $service), $establishes, 'GET /ping', '', $cameTo)->askedOf(ServiceId::called($service));
}

/** Starting sonarr, radarr and lidarr, where a proof did not hold: radarr stopped again, sonarr and lidarr left running for two reasons, one proof unproven and one that held. */
function theProofsThatDidNotAllHold(string $unasked = ''): WhatTheProofsOwedCameTo
{
    return WhatTheProofsOwedCameTo::said(
        TheProofs::these(
            aProofAskedOf('sonarr', 'Sonarr answers on its port', WhatAProofCameTo::passed()),
            aProofAskedOf('radarr', 'Radarr reaches its indexer', WhatAProofCameTo::failed(PluginLines::under('faults', 'It answered 502'))),
            aProofAskedOf('lidarr', 'Lidarr reads its library', WhatAProofCameTo::unproven('The library was still mounting')),
        ),
        Services::these(ServiceId::called('radarr')),
        TheServicesLeftRunning::these(
            AServiceLeftRunning::said(ServiceId::called('sonarr'), 'The engine did not answer the stop'),
            AServiceLeftRunning::said(ServiceId::called('lidarr'), 'The service was busy writing'),
            AServiceLeftRunning::said(ServiceId::called('whisparr'), 'The engine did not answer the stop'),
        ),
        $unasked,
    );
}

/** What starting the arr services reaches, with what their proofs came to. */
function whatStartingTheArrsReaches(WhatTheProofsOwedCameTo $proofs): WhatTheChangeReaches
{
    return WhatTheChangeReaches::said(Services::none(), Services::none(), Services::these(ServiceId::called('sonarr'), ServiceId::called('radarr'), ServiceId::called('lidarr')), TheServicesWaiting::none(), '')
        ->proving($proofs);
}

/** The indexer key as entered, starting the arr services. */
function theIndexerKeyEntered(WhatTheProofsOwedCameTo $proofs): TheSecretAsEntered
{
    return TheSecretAsEntered::said('indexer.key', WhoseASettingIs::theNamespaces('arr'), held: true, reaches: whatStartingTheArrsReaches($proofs), settings: theArrsWaiting());
}

/** A change to the indexer's address, rehearsed or written, starting the arr services. */
function theIndexerAddressChanged(WhatTheSettingRunDid $did, WhatTheProofsOwedCameTo $proofs): TheSettingAsChanged
{
    $change = ASettingChange::toHold('indexer.url', 'http://prowlarr:9696');

    return TheSettingAsChanged::said(ASettingChangeAsReported::moves($change, ASettingValue::nothing()), whatStartingTheArrsReaches($proofs), $did, AnOffer::named('settings-set:indexer.url:1'), theArrsWaiting());
}

/** The page about sonarr, entering through `$keeping` and changing through `$tuning`. */
function thePageAboutSonarr(EnteringASecret $keeping, AStackThatTunesItsSettings $tuning): WhatThisServiceWaitsFor
{
    $stack = theMachineTheArrsWaitOn();
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $screen = new WhatThisServiceWaitsFor($tuning, $keychain, $keeping, AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), AJobThatSays::nothing());
    $screen->setParams(['stack' => $stack->id()->stored(), 'about' => 'sonarr']);

    return $screen;
}

/** The page about sonarr, with the indexer key entered and the stack answering this at once. */
function theKeyEnteredOnSonarrsPage(WhatTheProofsOwedCameTo $proofs): WhatThisServiceWaitsFor
{
    $screen = thePageAboutSonarr(
        AStackThatTakesASecret::sayingAtOnce(WhatBecameOfTheWork::answered(theIndexerKeyEntered($proofs))),
        AStackThatTunesItsSettings::answering(theArrsWaiting(), WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome()),
    );
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);
    $screen->openTheSecret('indexer.key');
    $screen->secretTyped = 'typed-once';
    $screen->enterTheSecret();

    return $screen;
}

/**
 * Where each of these lines first stands among what is drawn, by the line.
 *
 * @param list<string> $said
 * @return array<string, int|false>
 */
function whereEachStands(array $said, string ...$lines): array
{
    $at = [];

    foreach ($lines as $line) {
        $at[$line] = array_search($line, $said, strict: true);
    }

    return $at;
}

it('names each service left running first, under the stack\'s reason, before anything else entering a secret came to', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theKeyEnteredOnSonarrsPage(theProofsThatDidNotAllHold()))->said();
    $at = whereEachStands(
        $said,
        Catalogue::line('plugins.proved.not_stopped', ['why' => 'The engine did not answer the stop']),
        Catalogue::line('plugins.proved.still_running', ['service' => 'sonarr']),
        Catalogue::line('plugins.proved.still_running', ['service' => 'whisparr']),
        Catalogue::line('plugins.proved.not_stopped', ['why' => 'The service was busy writing']),
        Catalogue::line('plugins.proved.still_running', ['service' => 'lidarr']),
        Catalogue::line('plugins.waiting.entered', ['secret' => 'indexer.key']),
    );

    $positions = array_values($at);
    $sorted = $positions;
    sort($sorted);

    expect($at)->each->toBeInt()
        ->and($positions)->toBe($sorted)
        ->and(array_count_values($said)[Catalogue::line('plugins.proved.left_running')] ?? 0)->toBe(2);
});

it('shows each service stopped again beside the proofs that did not hold, says the value given was kept, and the proof that held after them', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theKeyEnteredOnSonarrsPage(theProofsThatDidNotAllHold()))->said();
    $at = whereEachStands(
        $said,
        Catalogue::line('plugins.proved.stopped'),
        Catalogue::line('plugins.proved.value_kept'),
        Catalogue::line('plugins.proved.stopped_service', ['service' => 'radarr']),
        'Radarr reaches its indexer',
        'It answered 502',
        'Lidarr reads its library',
        'The library was still mounting',
        'Sonarr answers on its port',
    );

    $positions = array_values($at);
    $sorted = $positions;
    sort($sorted);

    expect($at)->each->toBeInt()
        ->and($positions)->toBe($sorted)
        ->and($said)->toContain(
            __('plugins.proof_asked_of', ['service' => 'radarr']),
            __('plugins.proof_asked_of', ['service' => 'lidarr']),
            __('plugins.proof_asked_of', ['service' => 'sonarr']),
            __('plugins.proof.failed'),
            __('plugins.proof.unproven'),
            __('plugins.proof.passed'),
        );
});

it('shows a proof that could not be run as that with the stack\'s reason, never as one that did not hold', function (): void {
    $only = WhatTheProofsOwedCameTo::said(
        TheProofs::these(aProofAskedOf('lidarr', 'Lidarr reads its library', WhatAProofCameTo::unproven('The library was still mounting'))),
        Services::none(),
        TheServicesLeftRunning::these(),
        '',
    );
    $said = WhatTheDeviceWouldDraw::by(theKeyEnteredOnSonarrsPage($only))->said();

    expect($said)->toContain(__('plugins.proof.unproven'), 'The library was still mounting')
        ->and($said)->not->toContain(__('plugins.proof.failed'))
        ->and($said)->not->toContain(__('plugins.proved.stopped'))
        ->and($said)->not->toContain(__('plugins.proved.left_running'));
});

it('says in the stack\'s words why the proofs went unasked, and says nothing of it where the stack did not', function (): void {
    $unasked = WhatTheDeviceWouldDraw::by(theKeyEnteredOnSonarrsPage(theProofsThatDidNotAllHold('The record could not be written')))->said();
    $asked = WhatTheDeviceWouldDraw::by(theKeyEnteredOnSonarrsPage(theProofsThatDidNotAllHold()))->said();

    expect($unasked)->toContain(__('plugins.proved.unasked', ['why' => 'The record could not be written']))
        ->and(implode("\n", $asked))->not->toContain(str_replace(':why', '', Catalogue::line('plugins.proved.unasked')));
});

it('keeps what the act came to on screen once it is done, frame after frame', function (): void {
    $screen = theKeyEnteredOnSonarrsPage(theProofsThatDidNotAllHold());
    WhatTheDeviceWouldDraw::by($screen);
    $screen->whileItRuns();
    $later = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($later)->toContain(
        __('plugins.proved.still_running', ['service' => 'sonarr']),
        __('plugins.proved.stopped_service', ['service' => 'radarr']),
        __('plugins.proved.value_kept'),
    );
});

it('draws nothing about proofs for an act that started nothing', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theKeyEnteredOnSonarrsPage(WhatTheProofsOwedCameTo::nothing()))->said();

    expect($said)->toContain(__('plugins.waiting.entered', ['secret' => 'indexer.key']))
        ->and($said)->not->toContain(__('plugins.proved.heading'));
});

it('shows what the proofs came to with a change to a setting that landed, first, and keeps it once landed', function (): void {
    $tuning = AStackThatTunesItsSettings::answering(
        theArrsWaiting(),
        WhatBecameOfTheWork::answered(theIndexerAddressChanged(WhatTheSettingRunDid::Rehearsed, WhatTheProofsOwedCameTo::nothing())),
        WhatBecameOfTheWork::answered(theIndexerAddressChanged(WhatTheSettingRunDid::Applied, theProofsThatDidNotAllHold())),
    );
    $screen = thePageAboutSonarr(AStackThatTakesASecret::neverAsked(), $tuning);
    WhatTheDeviceWouldDraw::onTheSecondFrame($screen);
    $screen->change('indexer.url');
    $screen->typed = 'http://prowlarr:9696';
    $screen->rehearse();
    $screen->whileItRuns();
    $rehearsed = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->agree();
    $screen->whileItRuns();
    $landed = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->whileItRuns();
    $later = WhatTheDeviceWouldDraw::by($screen)->said();
    $at = whereEachStands(
        $landed,
        Catalogue::line('plugins.proved.still_running', ['service' => 'sonarr']),
        Catalogue::line('plugins.proved.stopped_service', ['service' => 'radarr']),
        'Radarr reaches its indexer',
        'Sonarr answers on its port',
        Catalogue::line(WhatTheSettingRunDid::Applied->saidOnTheScreen()),
    );
    $positions = array_values($at);
    $sorted = $positions;
    sort($sorted);

    expect($rehearsed)->not->toContain(__('plugins.proved.heading'))
        ->and($at)->each->toBeInt()
        ->and($positions)->toBe($sorted)
        ->and($landed)->toContain(__('plugins.proved.value_kept'))
        ->and($later)->toContain(__('plugins.proved.still_running', ['service' => 'whisparr']), __('plugins.proved.stopped_service', ['service' => 'radarr']));
});
