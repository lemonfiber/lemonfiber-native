<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheServicesLeftRunning;

it('keeps every service left running in the stack\'s order, counted, reindexed from named arguments', function (): void {
    $left = TheServicesLeftRunning::these(
        first: AServiceLeftRunning::said(ServiceId::called('sonarr'), 'the engine did not answer'),
        second: AServiceLeftRunning::said(ServiceId::called('radarr'), 'the engine did not answer'),
    );

    expect(array_map(static fn(AServiceLeftRunning $service): string => $service->service()->named(), iterator_to_array($left, preserve_keys: true)))->toBe([0 => 'sonarr', 1 => 'radarr'])
        ->and($left)->toHaveCount(2)
        ->and(TheServicesLeftRunning::these())->toHaveCount(0);
});
