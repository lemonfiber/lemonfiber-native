<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AFilledAlong;
use Modules\Kernel\Api\Capability;
use Modules\Kernel\Api\FillSaysNothing;

it('names what a choice takes along, and refuses one filled by nobody', function (): void {
    $along = AFilledAlong::of(Capability::called('identity-source'), ' Plex ', ' ');

    expect($along->capability()->named())->toBe('identity-source')
        ->and($along->called())->toBe('Plex')
        ->and($along->was())->toBe('')
        ->and(static fn(): AFilledAlong => AFilledAlong::of(Capability::called('identity-source'), ' ', 'Jellyfin'))->toThrow(FillSaysNothing::class);
});
