<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AServiceNotMoved;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\WhatFollowedSaysNothing;

it('keeps the service and why, and refuses a blank reason', function (): void {
    $service = AServiceNotMoved::because(ServiceId::called('emby'), ' it never became healthy ');

    expect($service->service()->named())->toBe('emby')
        ->and($service->why())->toBe('it never became healthy')
        ->and(static fn(): AServiceNotMoved => AServiceNotMoved::because(ServiceId::called('emby'), ' '))->toThrow(WhatFollowedSaysNothing::class);
});
