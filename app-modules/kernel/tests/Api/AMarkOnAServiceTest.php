<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AMarkOnAService;
use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\WhatAProofCameTo;

/** A proof that did not hold, as a mark names it. */
function aProofTheMarkNames(): TheProofs
{
    return TheProofs::these(AProof::marked('answers', 'It answers on its port', WhatAProofCameTo::unproven('It did not answer in time'))->askedOf(ServiceId::called('sonarr')));
}

it('keeps a service stopped again with the proofs its mark names, and no reason', function (): void {
    $mark = AMarkOnAService::stoppedAgain(ServiceId::called('sonarr'))->naming(aProofTheMarkNames());

    expect($mark->service()->named())->toBe('sonarr')
        ->and($mark->isLeftRunning())->toBeFalse()
        ->and($mark->because())->toBe('')
        ->and($mark->isHeldBack())->toBeFalse()
        ->and(iterator_to_array($mark->proofs(), preserve_keys: true)[0]->proof())->toBe('answers');
});

it('keeps a service left running with the stack\'s reason, trimmed', function (): void {
    $mark = AMarkOnAService::leftRunning(ServiceId::called('radarr'), ' the engine did not answer ')->naming(aProofTheMarkNames());

    expect($mark->isLeftRunning())->toBeTrue()
        ->and($mark->because())->toBe('the engine did not answer')
        ->and($mark->isHeldBack())->toBeFalse();
});

it('says the proofs were held back where the stack gave none, never that none failed', function (): void {
    $stopped = AMarkOnAService::stoppedAgain(ServiceId::called('sonarr'));
    $running = AMarkOnAService::leftRunning(ServiceId::called('radarr'), '');

    expect($stopped->isHeldBack())->toBeTrue()
        ->and($stopped->proofs())->toHaveCount(0)
        ->and($running->isHeldBack())->toBeTrue()
        ->and($running->because())->toBe('')
        ->and(AMarkOnAService::stoppedAgain(ServiceId::called('sonarr'))->naming(TheProofs::these())->isHeldBack())->toBeFalse();
});
