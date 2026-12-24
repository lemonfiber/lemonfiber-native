<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function expect;
use function it;

use Modules\Sdk\Api\StopSeedingIsUnreadable;

it('names the field a stop-seeding answer left out', function (): void {
    expect(StopSeedingIsUnreadable::missing('download.standing')->getMessage())
        ->toBe('The stop-seeding envelope has no readable `download.standing`. This answer did not come from a lemonfiber of a version this app can read.');
});
