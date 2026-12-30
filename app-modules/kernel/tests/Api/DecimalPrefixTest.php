<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\RateUnit;

it('bands rates by the decimal prefixes, each a thousand times the one before', function (): void {
    expect([RateUnit::Kilobits->bits(), RateUnit::Megabits->bits(), RateUnit::Gigabits->bits()])->toBe([1_000, 1_000_000, 1_000_000_000]);
});
