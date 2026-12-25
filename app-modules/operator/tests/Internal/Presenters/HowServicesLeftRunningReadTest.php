<?php

declare(strict_types=1);

namespace Modules\Operator\Tests\Internal\Presenters;

use function expect;
use function it;

use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Operator\Internal\Presenters\HowServicesLeftRunningRead;
use Modules\Operator\Internal\ViewModels\TheServicesLeftRunningAsShown;

it('names each service left running under the reason the stack gave, in the order it first gave each reason', function (): void {
    $unstopped = TheServicesLeftRunning::these(
        AServiceLeftRunning::said(ServiceId::called('sonarr'), 'the engine did not answer the stop'),
        AServiceLeftRunning::said(ServiceId::called('lidarr'), 'the service was busy writing'),
        AServiceLeftRunning::said(ServiceId::called('gluetun'), 'the engine did not answer the stop'),
    );

    expect(new HowServicesLeftRunningRead()->grouped($unstopped))->toEqual([
        new TheServicesLeftRunningAsShown(because: 'the engine did not answer the stop', services: ['sonarr', 'gluetun']),
        new TheServicesLeftRunningAsShown(because: 'the service was busy writing', services: ['lidarr']),
    ]);
});

it('names nothing where nothing was left running', function (): void {
    expect(new HowServicesLeftRunningRead()->grouped(TheServicesLeftRunning::these()))->toBe([]);
});
