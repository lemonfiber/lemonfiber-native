<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AMarkOnAService;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheMarksOnServices;

it('keeps every mark in the stack\'s order, counted, reindexed from named arguments', function (): void {
    $marked = TheMarksOnServices::these(
        first: AMarkOnAService::stoppedAgain(ServiceId::called('sonarr')),
        second: AMarkOnAService::leftRunning(ServiceId::called('radarr'), 'the engine did not answer'),
    );

    expect(array_map(static fn(AMarkOnAService $mark): string => $mark->service()->named(), iterator_to_array($marked, preserve_keys: true)))->toBe([0 => 'sonarr', 1 => 'radarr'])
        ->and($marked)->toHaveCount(2)
        ->and(TheMarksOnServices::none())->toHaveCount(0);
});
