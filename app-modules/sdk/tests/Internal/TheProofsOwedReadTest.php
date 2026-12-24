<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function array_map;
use function expect;
use function implode;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Sdk\Api\SettingsAreUnreadable;
use Modules\Sdk\Internal\TheProofsOwedRead;

use function sprintf;

/**
 * A proof asked of a service an act started, as `proved` carries it, with whatever a case changes.
 *
 * @param array<string, mixed> $changed
 *
 * @return array<string, mixed>
 */
function aProofProved(array $changed = []): array
{
    return [
        'proof' => 'answers',
        'of' => 'sonarr',
        'establishes' => 'It answers on its port',
        'asks' => 'GET /ping',
        'why' => 'Nothing else works if it does not',
        'came_to' => ['outcome' => 'failed', 'faults' => ['It answered 502']],
        ...$changed,
    ];
}

/**
 * An act's table carrying what its proofs came to, with whatever a case changes.
 *
 * @param array<string, mixed> $changed
 *
 * @return array<string, mixed>
 */
function anActThatStartedServices(array $changed = []): array
{
    return [
        'proved' => [aProofProved(), aProofProved(['proof' => 'indexes', 'of' => null, 'establishes' => 'It reaches its indexer', 'came_to' => ['outcome' => 'passed']])],
        'stopped' => ['radarr'],
        'unstopped' => [['service' => 'sonarr', 'because' => 'the engine did not answer']],
        'unasked' => ' the record could not be written ',
        ...$changed,
    ];
}

/** What the reading of a proof came to, folded. */
function aProofRead(AProof $proof): string
{
    return sprintf('%s of %s: %s (%s)', $proof->proof(), $proof->service(), $proof->cameTo()->says()->value, implode(', ', iterator_to_array($proof->cameTo()->said(), preserve_keys: false)));
}

/** What a reading came to, folded. */
function foldTheProofsAnActOwed(WhatTheProofsOwedCameTo $came): string
{
    $proofs = [];

    foreach ($came->proved() as $proof) {
        $proofs[] = aProofRead($proof);
    }

    $stopped = [];

    foreach ($came->stopped() as $service) {
        $stopped[] = $service->named();
    }

    $left = [];

    foreach ($came->unstopped() as $service) {
        $left[] = sprintf('%s because %s', $service->service()->named(), $service->because());
    }

    return sprintf('%s | stopped %s | left %s | unasked %s', implode('; ', $proofs), implode(',', $stopped), implode(',', $left), $came->unasked());
}

/**
 * Why reading this act was refused, by the message it was refused with.
 *
 * @param array<mixed> $act
 */
function whyTheProofsOwedWereRefused(array $act): string
{
    try {
        TheProofsOwedRead::in($act, 'change');
    } catch (SettingsAreUnreadable $why) {
        return $why->getMessage();
    }

    return 'read';
}

it('reads each proof asked with the service it asks, each service stopped again or left running with why, and why they went unasked', function (): void {
    expect(foldTheProofsAnActOwed(TheProofsOwedRead::in(anActThatStartedServices(), 'change')))
        ->toBe('answers of sonarr: failed (It answered 502); indexes of : passed () | stopped radarr | left sonarr because the engine did not answer | unasked the record could not be written');
});

it('reads an act whose proofs all went unsaid as one owing nothing, and a missing reason as the stack saying none', function (): void {
    $read = TheProofsOwedRead::in(anActThatStartedServices(['proved' => [], 'stopped' => [], 'unstopped' => [], 'unasked' => null]), 'entered');

    expect(foldTheProofsAnActOwed($read))->toBe(' | stopped  | left  | unasked ');
});

it('reads a proof that could not conclude with the stack\'s reason, and one not asked as not asked', function (): void {
    $read = TheProofsOwedRead::in(anActThatStartedServices(['proved' => [
        aProofProved(['came_to' => ['outcome' => 'unproven', 'why' => 'the service did not settle']]),
        aProofProved(['came_to' => null]),
    ]]), 'change');

    expect(array_map(static fn(AProof $proof): WhatAProofSays => $proof->cameTo()->says(), iterator_to_array($read->proved(), preserve_keys: false)))
        ->toBe([WhatAProofSays::Unproven, WhatAProofSays::NotAsked])
        ->and(iterator_to_array(iterator_to_array($read->proved(), preserve_keys: false)[0]->cameTo()->said(), preserve_keys: false))->toBe(['the service did not settle']);
});

it('refuses what it cannot read, naming where it sits', function (array $act, string $where): void {
    expect(whyTheProofsOwedWereRefused($act))->toContain(sprintf('`%s`', $where));
})->with([
    'no proofs at all' => [anActThatStartedServices(['proved' => null]), 'change.proved'],
    'proofs keyed by name' => [anActThatStartedServices(['proved' => ['a' => aProofProved()]]), 'change.proved'],
    'a proof that is a word' => [anActThatStartedServices(['proved' => ['answers']]), 'change.proved.0'],
    'a proof with no claim' => [anActThatStartedServices(['proved' => [aProofProved(['establishes' => ' '])]]), 'change.proved.0.establishes'],
    'a proof asked of a number' => [anActThatStartedServices(['proved' => [aProofProved(['of' => 7])]]), 'change.proved.0.of'],
    'an outcome that is a word' => [anActThatStartedServices(['proved' => [aProofProved(['came_to' => 'failed'])]]), 'change.proved.0.came_to'],
    'an outcome this app has no reading for' => [anActThatStartedServices(['proved' => [aProofProved(['came_to' => ['outcome' => 'not_asked']])]]), 'change.proved.0.came_to.outcome'],
    'a failure with no faults' => [anActThatStartedServices(['proved' => [aProofProved(['came_to' => ['outcome' => 'failed']])]]), 'change.proved.0.faults'],
    'no word on what was stopped' => [anActThatStartedServices(['stopped' => null]), 'change.stopped'],
    'a service stopped named by a number' => [anActThatStartedServices(['stopped' => [7]]), 'change.stopped.0'],
    'no word on what was left running' => [anActThatStartedServices(['unstopped' => null]), 'change.unstopped'],
    'services left running keyed by name' => [anActThatStartedServices(['unstopped' => ['sonarr' => ['service' => 'sonarr', 'because' => 'no']]]), 'change.unstopped'],
    'a service left running that is a word' => [anActThatStartedServices(['unstopped' => ['sonarr']]), 'change.unstopped.0'],
    'a service left running with no name' => [anActThatStartedServices(['unstopped' => [['because' => 'no']]]), 'change.unstopped.0.service'],
    'a service left running with no reason' => [anActThatStartedServices(['unstopped' => [['service' => 'sonarr', 'because' => ' ']]]), 'change.unstopped.0.because'],
    'why they went unasked, as a number' => [anActThatStartedServices(['unasked' => 7]), 'change.unasked'],
]);

it('names every outcome a proof asked comes to where one says it was not asked, and reads a word this app has no word for as something', function (): void {
    $why = whyTheProofsOwedWereRefused(anActThatStartedServices(['proved' => [aProofProved(['came_to' => ['outcome' => 'not_asked']])]]));

    expect($why)->toContain('`not_asked`', '`passed`')
        ->and($why)->not->toContain('`something`')
        ->and(whyTheProofsOwedWereRefused(anActThatStartedServices(['proved' => [aProofProved(['came_to' => ['outcome' => 'maybe']])]])))->toBe('read');
});

it('keeps the service and reason a service was left running for as the stack said them', function (): void {
    $left = iterator_to_array(TheProofsOwedRead::in(anActThatStartedServices(), 'change')->unstopped(), preserve_keys: false);

    expect($left)->toEqual([AServiceLeftRunning::said(ServiceId::called('sonarr'), 'the engine did not answer')]);
});
