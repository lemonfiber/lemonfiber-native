<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function expect;
use function it;

use Modules\Sdk\Api\PausingIsUnreadable;

it('names the field a pausing answer left out', function (): void {
    expect(PausingIsUnreadable::missing('clients.0.client')->getMessage())
        ->toBe('The pausing envelope has no readable `clients.0.client`. This answer did not come from a lemonfiber of a version this app can read.');
});
