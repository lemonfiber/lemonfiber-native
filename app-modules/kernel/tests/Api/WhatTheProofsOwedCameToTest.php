<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_keys;
use function expect;
use function it;
use function iterator_count;
use function iterator_to_array;

use Modules\Kernel\Api\AConnection;
use Modules\Kernel\Api\APartInFront;
use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\HowAConnectionEnded;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheConnections;
use Modules\Kernel\Api\ThePartsInFront;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheWiringSaysNothing;
use Modules\Kernel\Api\WhatAProofCameTo;
use Modules\Kernel\Api\WhatClaimingCameTo;
use Modules\Kernel\Api\WhatItWouldBreak;
use Modules\Kernel\Api\WhatTheChangeReaches;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Kernel\Api\WhereAConnectionStands;
use Tests\Support\AProofNotHeld;

it('keeps each proof asked, each service stopped again or left running, and why they went unasked, as the stack said them', function (): void {
    $proved = TheProofs::these(AProof::of('answers', 'It answers on its port', 'GET /ping', '', WhatAProofCameTo::passed())->askedOf(ServiceId::called('sonarr')));
    $stopped = Services::these(ServiceId::called('radarr'));
    $unstopped = TheServicesLeftRunning::these(AServiceLeftRunning::said(ServiceId::called('sonarr'), 'the engine did not answer'));
    $came = WhatTheProofsOwedCameTo::said($proved, $stopped, $unstopped, 'the record could not be written');

    expect($came->proved())->toBe($proved)
        ->and($came->stopped())->toBe($stopped)
        ->and($came->unstopped())->toBe($unstopped)
        ->and($came->unasked())->toBe('the record could not be written')
        ->and(iterator_count($came->proved()))->toBe(1)
        ->and(iterator_to_array($proved, preserve_keys: false)[0]->service())->toBe('sonarr');
});

it('owes nothing for an act that started nothing, which is what a change reaches until it is told otherwise', function (): void {
    $nothing = WhatTheProofsOwedCameTo::nothing();
    $reaches = WhatTheChangeReaches::said(Services::none(), Services::none(), Services::none(), TheServicesWaiting::none(), '');
    $proving = WhatTheProofsOwedCameTo::said(TheProofs::these(), Services::these(ServiceId::called('radarr')), TheServicesLeftRunning::these(), '');

    expect(iterator_count($nothing->proved()))->toBe(0)
        ->and($nothing->stopped()->isEmpty())->toBeTrue()
        ->and($nothing->unstopped())->toHaveCount(0)
        ->and($nothing->unasked())->toBe('')
        ->and($reaches->proofs())->toEqual($nothing)
        ->and($reaches->proving($proving)->proofs())->toBe($proving)
        ->and($reaches->proving($proving)->restarts())->toBe($reaches->restarts());
});

it('keeps what claiming the parts in front came to, and names a service as left running only where the stack does', function (): void {
    $unstopped = TheServicesLeftRunning::these(AServiceLeftRunning::said(ServiceId::called('sonarr'), 'the engine did not answer'));
    $came = WhatTheProofsOwedCameTo::said(TheProofs::these(), Services::these(ServiceId::called('radarr')), $unstopped, '');
    $claims = WhatClaimingCameTo::said(
        TheConnections::these(AConnection::of('gluetun in front of qbittorrent', WhatItWouldBreak::nothing(), HowAConnectionEnded::plainly(WhereAConnectionStands::Wired))),
        ThePartsInFront::these(APartInFront::said(ServiceId::called('sonarr'), 'arr', 'the port is held')),
        ThePartsInFront::these(),
    );
    $claiming = $came->claiming($claims);

    expect($came->claims())->toEqual(WhatClaimingCameTo::nothing())
        ->and($claiming->claims())->toBe($claims)
        ->and([$claiming->proved(), $claiming->stopped(), $claiming->unstopped(), $claiming->unasked()])->toBe([$came->proved(), $came->stopped(), $came->unstopped(), ''])
        ->and($came->leftRunning(ServiceId::called('sonarr')))->toBeTrue()
        ->and($came->leftRunning(ServiceId::called('radarr')))->toBeFalse()
        ->and(WhatTheProofsOwedCameTo::nothing()->leftRunning(ServiceId::called('sonarr')))->toBeFalse();
});

it('claims nothing until told, and keeps each claim, each part not claimed and each part unchecked in the stack\'s order', function (): void {
    $nothing = WhatClaimingCameTo::nothing();
    $parts = ThePartsInFront::these(...['a' => APartInFront::said(ServiceId::called('sonarr'), '', 'no adapter answers'), 'b' => APartInFront::said(ServiceId::called('radarr'), 'arr', 'held')]);
    $connections = TheConnections::these(...['a' => AConnection::of('traefik in front of jellyfin', WhatItWouldBreak::nothing(), HowAConnectionEnded::plainly(WhereAConnectionStands::Wired))]);
    $claims = WhatClaimingCameTo::said($connections, $parts, ThePartsInFront::these());

    expect([$nothing->claimed()->count(), $nothing->unclaimed()->count(), $nothing->unchecked()->count()])->toBe([0, 0, 0])
        ->and($claims->claimed())->toBe($connections)
        ->and($claims->unclaimed())->toBe($parts)
        ->and($claims->unchecked())->toHaveCount(0)
        ->and(array_keys(iterator_to_array($parts, preserve_keys: true)))->toBe([0, 1])
        ->and(array_keys(iterator_to_array($connections, preserve_keys: true)))->toBe([0]);
});

it('keeps a part by its service, the adapter asked or none, and the stack\'s reason, and refuses a blank reason', function (): void {
    $part = APartInFront::said(ServiceId::called('sonarr'), ' arr ', ' the port is held ');

    expect([$part->service()->named(), $part->adapter(), $part->why()])->toBe(['sonarr', 'arr', 'the port is held'])
        ->and(APartInFront::said(ServiceId::called('sonarr'), '', 'held')->adapter())->toBe('')
        ->and(static fn(): APartInFront => APartInFront::said(ServiceId::called('sonarr'), 'arr', ' '))->toThrow(TheWiringSaysNothing::class, '`why`');
});

it('held throughout only where every part was claimed, every proof asked and nothing stopped again or left running', function (string $how): void {
    expect(WhatTheProofsOwedCameTo::nothing()->heldThroughout())->toBeTrue()
        ->and(AProofNotHeld::named($how)->heldThroughout())->toBeFalse();
})->with(AProofNotHeld::everyWay());
