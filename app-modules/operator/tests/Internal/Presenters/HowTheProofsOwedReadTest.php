<?php

declare(strict_types=1);

namespace Modules\Operator\Tests\Internal\Presenters;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\AConnection;
use Modules\Kernel\Api\APartInFront;
use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\HowAConnectionEnded;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheConnections;
use Modules\Kernel\Api\ThePartsInFront;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatAProofCameTo;
use Modules\Kernel\Api\WhatClaimingCameTo;
use Modules\Kernel\Api\WhatItWouldBreak;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Kernel\Api\WhereAConnectionStands;
use Modules\Operator\Internal\Presenters\HowTheProofsOwedRead;
use Modules\Operator\Internal\ViewModels\AConnectionAsShown;
use Modules\Operator\Internal\ViewModels\APartInFrontAsShown;
use Modules\Operator\Internal\ViewModels\TheProofsOwedAsShown;
use Modules\Operator\Internal\ViewModels\TheServicesLeftRunningAsShown;

/**
 * A first start that could not claim the part in front of sonarr or radarr, could stop radarr again and not sonarr, left prowlarr unchecked, claimed gluetun's part, and asked two proofs.
 *
 * @param list<AServiceLeftRunning> $unstopped
 */
function aFirstStartThatClaimedParts(array $unstopped): WhatTheProofsOwedCameTo
{
    return WhatTheProofsOwedCameTo::said(
        TheProofs::these(
            AProof::of('indexes', 'It reaches its indexer', 'GET /api/v3/indexer', '', WhatAProofCameTo::failed(PluginLines::under('faults', 'It answered 502'))),
            AProof::of('answers', 'It answers on its port', 'GET /ping', '', WhatAProofCameTo::passed()),
        ),
        Services::these(ServiceId::called('radarr')),
        TheServicesLeftRunning::these(...$unstopped),
        '',
    )->claiming(WhatClaimingCameTo::said(
        TheConnections::these(AConnection::of('gluetun in front of qbittorrent', WhatItWouldBreak::nothing(), HowAConnectionEnded::restarted('sabnzbd was left as it was'))),
        ThePartsInFront::these(
            APartInFront::said(ServiceId::called('sonarr'), 'arr', 'the port is held by another project'),
            APartInFront::said(ServiceId::called('radarr'), '', 'no adapter answers for it'),
        ),
        ThePartsInFront::these(APartInFront::said(ServiceId::called('prowlarr'), 'arr', 'the engine did not answer')),
    ));
}

it('draws a part that could not be claimed as stopped again, and as still running where the stack could not stop its service again, never as stopped', function (): void {
    $shown = HowTheProofsOwedRead::afterAStartOrAnUpdate()->came(aFirstStartThatClaimedParts([AServiceLeftRunning::said(ServiceId::called('sonarr'), 'the engine did not answer the stop')]));

    expect($shown->unclaimed)->toEqual([
        new APartInFrontAsShown(said: 'plugins.proved.unclaimed_running', service: 'sonarr', adapter: 'arr', why: 'the port is held by another project'),
        new APartInFrontAsShown(said: 'plugins.proved.unclaimed_stopped', service: 'radarr', adapter: '', why: 'no adapter answers for it'),
    ])
        ->and($shown->leftRunning)->toEqual([new TheServicesLeftRunningAsShown(because: 'the engine did not answer the stop', services: ['sonarr'])]);
});

it('draws every part that could not be claimed as stopped again where the stack names none it could not stop', function (): void {
    $shown = HowTheProofsOwedRead::afterAStartOrAnUpdate()->came(aFirstStartThatClaimedParts([]));

    expect(array_map(static fn(APartInFrontAsShown $part): string => $part->said, $shown->unclaimed))->toBe(['plugins.proved.unclaimed_stopped', 'plugins.proved.unclaimed_stopped'])
        ->and($shown->leftRunning)->toBe([]);
});

it('draws each part whose holder could not be checked as left running, and each claim as a connection with what a restart left as it was', function (): void {
    $shown = HowTheProofsOwedRead::afterAStartOrAnUpdate()->came(aFirstStartThatClaimedParts([]));

    expect($shown->unchecked)->toEqual([new APartInFrontAsShown(said: 'plugins.proved.unchecked', service: 'prowlarr', adapter: 'arr', why: 'the engine did not answer')])
        ->and($shown->claimed)->toEqual([new AConnectionAsShown(
            connection: 'gluetun in front of qbittorrent',
            stateSaid: 'stacks.wiring.state.restarted',
            said: '',
            ours: '',
            yours: '',
            credential: '',
            cure: '',
            breakage: '',
            remediation: '',
            leftAloneByDeclaration: false,
            left: 'sabnzbd was left as it was',
        )])
        ->and([$shown->stopped, $shown->kept, $shown->asksAnything()])->toBe([['radarr'], '', true]);
});

it('says the value given was kept only of an act that gave one', function (): void {
    expect(HowTheProofsOwedRead::afterAValueGiven()->came(aFirstStartThatClaimedParts([]))->kept)->toBe('plugins.proved.value_kept')
        ->and(HowTheProofsOwedRead::afterAStartOrAnUpdate()->came(aFirstStartThatClaimedParts([]))->kept)->toBe('');
});

it('draws nothing of an act that started nothing, and no heading over proofs where none was asked', function (): void {
    $claimsOnly = WhatTheProofsOwedCameTo::nothing()->claiming(WhatClaimingCameTo::said(
        TheConnections::these(AConnection::of('traefik in front of jellyfin', WhatItWouldBreak::nothing(), HowAConnectionEnded::plainly(WhereAConnectionStands::Something))),
        ThePartsInFront::these(),
        ThePartsInFront::these(),
    ));

    expect(HowTheProofsOwedRead::afterAStartOrAnUpdate()->came(WhatTheProofsOwedCameTo::nothing()))->toEqual(TheProofsOwedAsShown::none())
        ->and(TheProofsOwedAsShown::none()->asksAnything())->toBeFalse()
        ->and(HowTheProofsOwedRead::afterAStartOrAnUpdate()->came($claimsOnly)->asksAnything())->toBeFalse()
        ->and(HowTheProofsOwedRead::afterAStartOrAnUpdate()->came($claimsOnly)->claimed[0]->stateSaid)->toBe(TheWordsForSomethingElse::SAID);
});
