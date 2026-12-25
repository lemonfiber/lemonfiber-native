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
use Modules\Kernel\Api\ThePartsInFront;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Sdk\Api\LifecycleIsUnreadable;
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
 * A settings act read as `entered` and `change` are, refused as the settings envelope refuses.
 *
 * @param array<mixed> $act
 */
function theSettingsActRead(array $act, string $at): WhatTheProofsOwedCameTo
{
    return TheProofsOwedRead::in(
        $act,
        $at,
        static fn(string $where): SettingsAreUnreadable => SettingsAreUnreadable::missing($where),
        static fn(string $where, string $said, string ...$accepted): SettingsAreUnreadable => SettingsAreUnreadable::word($where, $said, ...$accepted),
    );
}

/**
 * A start's report read as the lifecycle envelope carries it, refused as that envelope refuses.
 *
 * @param array<mixed> $report
 */
function theStartsReportRead(array $report): WhatTheProofsOwedCameTo
{
    return TheProofsOwedRead::ifSaid(
        $report,
        '',
        static fn(string $where): LifecycleIsUnreadable => LifecycleIsUnreadable::at($where),
        static fn(string $where, string $said, string ...$accepted): LifecycleIsUnreadable => LifecycleIsUnreadable::word($where, $said, ...$accepted),
    );
}

/**
 * Why reading this act was refused, by the message it was refused with.
 *
 * @param array<mixed> $act
 */
function whyTheProofsOwedWereRefused(array $act): string
{
    try {
        theSettingsActRead($act, 'change');
    } catch (SettingsAreUnreadable $why) {
        return $why->getMessage();
    }

    return 'read';
}

it('reads each proof asked with the service it asks, each service stopped again or left running with why, and why they went unasked', function (): void {
    expect(foldTheProofsAnActOwed(theSettingsActRead(anActThatStartedServices(), 'change')))
        ->toBe('answers of sonarr: failed (It answered 502); indexes of : passed () | stopped radarr | left sonarr because the engine did not answer | unasked the record could not be written');
});

it('reads an act whose proofs all went unsaid as one owing nothing, and a missing reason as the stack saying none', function (): void {
    $read = theSettingsActRead(anActThatStartedServices(['proved' => [], 'stopped' => [], 'unstopped' => [], 'unasked' => null]), 'entered');

    expect(foldTheProofsAnActOwed($read))->toBe(' | stopped  | left  | unasked ');
});

it('reads a proof that could not conclude with the stack\'s reason, and one not asked as not asked', function (): void {
    $read = theSettingsActRead(anActThatStartedServices(['proved' => [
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
    'a service stopped named by nothing' => [anActThatStartedServices(['stopped' => [' ']]), 'change.stopped.0'],
    'no word on what was left running' => [anActThatStartedServices(['unstopped' => null]), 'change.unstopped'],
    'services left running keyed by name' => [anActThatStartedServices(['unstopped' => ['sonarr' => ['service' => 'sonarr', 'because' => 'no']]]), 'change.unstopped'],
    'a service left running that is a word' => [anActThatStartedServices(['unstopped' => ['sonarr']]), 'change.unstopped.0.service'],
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
    $left = iterator_to_array(theSettingsActRead(anActThatStartedServices(), 'change')->unstopped(), preserve_keys: false);

    expect($left)->toEqual([AServiceLeftRunning::said(ServiceId::called('sonarr'), 'the engine did not answer')]);
});

/** What claiming the parts in front of the services an act started came to, folded. */
function foldTheClaims(WhatTheProofsOwedCameTo $came): string
{
    $claimed = [];

    foreach ($came->claims()->claimed() as $connection) {
        $claimed[] = sprintf('%s %s%s', $connection->connection(), $connection->ended()->state()->value, $connection->ended()->left() === '' ? '' : sprintf(' (%s)', $connection->ended()->left()));
    }

    $parts = static function (ThePartsInFront $parts): string {
        $said = [];

        foreach ($parts as $part) {
            $said[] = sprintf('%s by %s: %s', $part->service()->named(), $part->adapter() === '' ? 'none named' : $part->adapter(), $part->why());
        }

        return implode('; ', $said);
    };

    return sprintf('claimed %s | unclaimed %s | unchecked %s', implode('; ', $claimed), $parts($came->claims()->unclaimed()), $parts($came->claims()->unchecked()));
}

/**
 * A start's report carrying everything a first start says, with whatever a case changes.
 *
 * @param array<string, mixed> $changed
 *
 * @return array<string, mixed>
 */
function aStartThatClaimedParts(array $changed = []): array
{
    return [
        'action' => 'up',
        'claimed' => [
            ['connection' => 'gluetun in front of qbittorrent', 'severity' => ['severity' => 'informational'], 'state' => ['state' => 'restarted', 'service' => 'qbittorrent', 'left' => 'sabnzbd was left as it was']],
            ['connection' => 'traefik in front of jellyfin', 'severity' => ['severity' => 'informational'], 'state' => ['state' => 'claimed-by-a-later-word']],
        ],
        'unclaimed' => [
            ['service' => 'sonarr', 'adapter' => 'arr', 'why' => 'the port is held by another project'],
            ['service' => 'radarr', 'adapter' => null, 'why' => 'no adapter answers for it'],
        ],
        'unchecked' => [['service' => 'prowlarr', 'adapter' => 'arr', 'why' => 'the engine did not answer']],
        'proved' => [aProofProved()],
        'stopped' => ['radarr'],
        'unstopped' => [['service' => 'sonarr', 'because' => 'the engine did not answer the stop']],
        'unasked' => 'the record could not be written',
        ...$changed,
    ];
}

/**
 * Why reading this start's report was refused, by the message it was refused with.
 *
 * @param array<mixed> $report
 */
function whyTheStartsReportWasRefused(array $report): string
{
    try {
        theStartsReportRead($report);
    } catch (LifecycleIsUnreadable $why) {
        return $why->getMessage();
    }

    return 'read';
}

it('reads each claim a settings act asked as a connection and each part whose holder could not be checked, and no part as unclaimed', function (): void {
    $read = theSettingsActRead(anActThatStartedServices([
        'claimed' => [['connection' => 'gluetun in front of qbittorrent', 'severity' => ['severity' => 'informational'], 'state' => ['state' => 'wired']]],
        'unchecked' => [['service' => 'prowlarr', 'adapter' => 'arr', 'why' => 'the engine did not answer']],
        'unclaimed' => [['service' => 'sonarr', 'why' => 'not carried on a settings act']],
    ]), 'change');

    expect(foldTheClaims($read))->toBe('claimed gluetun in front of qbittorrent wired | unclaimed  | unchecked prowlarr by arr: the engine did not answer');
});

it('reads a settings act that says nothing of its claims as one that claimed nothing', function (): void {
    expect(foldTheClaims(theSettingsActRead(anActThatStartedServices(), 'entered')))->toBe('claimed  | unclaimed  | unchecked ');
});

it('reads everything a start says of a first start, a claim this app has no word for as one, and a part with no adapter named as none', function (): void {
    $read = theStartsReportRead(aStartThatClaimedParts());

    expect(foldTheClaims($read))->toBe(
        'claimed gluetun in front of qbittorrent restarted (sabnzbd was left as it was); traefik in front of jellyfin something'
        . ' | unclaimed sonarr by arr: the port is held by another project; radarr by none named: no adapter answers for it'
        . ' | unchecked prowlarr by arr: the engine did not answer',
    )
        ->and(foldTheProofsAnActOwed($read))->toBe('answers of sonarr: failed (It answered 502) | stopped radarr | left sonarr because the engine did not answer the stop | unasked the record could not be written')
        ->and($read->leftRunning(ServiceId::called('sonarr')))->toBeTrue()
        ->and($read->leftRunning(ServiceId::called('radarr')))->toBeFalse();
});

it('reads a start that says nothing of a first start as one that came to nothing', function (): void {
    $read = theStartsReportRead(['action' => 'up']);

    expect(foldTheClaims($read))->toBe('claimed  | unclaimed  | unchecked ')
        ->and(foldTheProofsAnActOwed($read))->toBe(' | stopped  | left  | unasked ');
});

it('refuses what it cannot read of a start, naming where it sits from the top of the answer', function (array $report, string $where): void {
    expect(whyTheStartsReportWasRefused($report))->toContain(sprintf('`%s`', $where));
})->with([
    'proofs that are a word' => [aStartThatClaimedParts(['proved' => 'answers']), 'proved'],
    'a proof that is a word' => [aStartThatClaimedParts(['proved' => ['answers']]), 'proved.0'],
    'an outcome this app has no reading for' => [aStartThatClaimedParts(['proved' => [aProofProved(['came_to' => ['outcome' => 'not_asked']])]]), 'proved.0.came_to.outcome'],
    'a service stopped named by a number' => [aStartThatClaimedParts(['stopped' => [7]]), 'stopped.0'],
    'a service stopped named by nothing' => [aStartThatClaimedParts(['stopped' => ['sonarr', ' ']]), 'stopped.1'],
    'a service left running with no reason' => [aStartThatClaimedParts(['unstopped' => [['service' => 'sonarr']]]), 'unstopped.0.because'],
    'a claim that is a word' => [aStartThatClaimedParts(['claimed' => ['gluetun']]), 'claimed.0.connection'],
    'a claim with no state' => [aStartThatClaimedParts(['claimed' => [['connection' => 'gluetun', 'severity' => ['severity' => 'informational']]]]), 'claimed.0.state'],
    'a restart that left a number' => [aStartThatClaimedParts(['claimed' => [['connection' => 'gluetun', 'severity' => ['severity' => 'informational'], 'state' => ['state' => 'restarted', 'service' => 'q', 'left' => 7]]]]), 'claimed.0.left'],
    'a part not claimed that is a word' => [aStartThatClaimedParts(['unclaimed' => ['sonarr']]), 'unclaimed.0.service'],
    'a part not claimed with no reason' => [aStartThatClaimedParts(['unclaimed' => [['service' => 'sonarr', 'why' => ' ']]]), 'unclaimed.0.why'],
    'a part not claimed by an adapter that is a number' => [aStartThatClaimedParts(['unclaimed' => [['service' => 'sonarr', 'adapter' => 7, 'why' => 'no']]]), 'unclaimed.0.adapter'],
    'a part unchecked that is a word' => [aStartThatClaimedParts(['unchecked' => ['prowlarr']]), 'unchecked.0.service'],
    'a part unchecked with no adapter' => [aStartThatClaimedParts(['unchecked' => [['service' => 'prowlarr', 'why' => 'no']]]), 'unchecked.0.adapter'],
    'a part unchecked with no service' => [aStartThatClaimedParts(['unchecked' => [['adapter' => 'arr', 'why' => 'no']]]), 'unchecked.0.service'],
    'why they went unasked, as a number' => [aStartThatClaimedParts(['unasked' => 7]), 'unasked'],
]);

it('names every outcome a proof asked comes to where a start says one was not asked', function (): void {
    expect(whyTheStartsReportWasRefused(aStartThatClaimedParts(['proved' => [aProofProved(['came_to' => ['outcome' => 'not_asked']])]])))
        ->toContain('The lifecycle envelope says `proved.0.came_to.outcome` is `not_asked`', '`passed`');
});
