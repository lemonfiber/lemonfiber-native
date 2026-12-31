<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\ACapabilityStillFilled;
use Modules\Kernel\Api\Capability;
use Modules\Kernel\Api\PluginSaysNothing;
use Modules\Kernel\Api\WhetherAFillerRuns;

it('names both sides of a capability another service goes on filling, and refuses either left blank', function (): void {
    $filled = ACapabilityStillFilled::by(Capability::called('transcode'), ' Unmanic ', ' Tdarr ', WhetherAFillerRuns::Runs);

    expect($filled->capability()->named())->toBe('transcode')
        ->and($filled->filler())->toBe('Unmanic')
        ->and($filled->candidate())->toBe('Tdarr')
        ->and($filled->runs())->toBe(WhetherAFillerRuns::Runs)
        ->and(static fn(): ACapabilityStillFilled => ACapabilityStillFilled::by(Capability::called('transcode'), ' ', 'Tdarr', WhetherAFillerRuns::Runs))->toThrow(PluginSaysNothing::class, 'filler')
        ->and(static fn(): ACapabilityStillFilled => ACapabilityStillFilled::by(Capability::called('transcode'), 'Unmanic', ' ', WhetherAFillerRuns::Runs))->toThrow(PluginSaysNothing::class, 'candidate');
});
