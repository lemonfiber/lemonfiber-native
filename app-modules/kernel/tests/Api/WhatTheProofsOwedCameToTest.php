<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;
use function iterator_count;
use function iterator_to_array;

use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\WhatAProofCameTo;
use Modules\Kernel\Api\WhatTheChangeReaches;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;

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
