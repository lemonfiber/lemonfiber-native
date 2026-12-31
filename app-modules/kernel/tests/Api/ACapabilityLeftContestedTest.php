<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\ACapabilityLeftContested;
use Modules\Kernel\Api\PluginLines;

it('says what fills a contested capability until then and how it fares, and nothing where nothing does', function (): void {
    $contest = ACapabilityLeftContested::over('transcode', 'sonarr', PluginLines::none());
    $filled = ACapabilityLeftContested::filledUntilThen('transcode', 'sonarr', PluginLines::none(), ' Unmanic ', goesOn: true);

    expect($contest->now())->toBe('')
        ->and($contest->goesOn())->toBeFalse()
        ->and($filled->now())->toBe('Unmanic')
        ->and($filled->goesOn())->toBeTrue()
        ->and($filled->capability())->toBe('transcode')
        ->and($filled->by())->toBe('sonarr');
});
