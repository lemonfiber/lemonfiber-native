<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\SettingSaysNothing;

it('keeps the service and the stack\'s reason, trimmed', function (): void {
    $left = AServiceLeftRunning::said(ServiceId::called('sonarr'), '  the engine did not answer  ');

    expect($left->service()->named())->toBe('sonarr')
        ->and($left->because())->toBe('the engine did not answer');
});

it('refuses a service left running with no reason', function (): void {
    expect(static fn(): AServiceLeftRunning => AServiceLeftRunning::said(ServiceId::called('sonarr'), '  '))
        ->toThrow(SettingSaysNothing::class);
});
