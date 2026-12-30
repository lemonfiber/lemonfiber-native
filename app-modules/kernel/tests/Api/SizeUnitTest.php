<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\SizeUnit;

it('bands sizes by the binary prefixes, each 1,024 times the one after, down to a byte', function (): void {
    expect(array_map(static fn(SizeUnit $unit): int => $unit->bytes(), SizeUnit::cases()))->toBe([1_024 ** 4, 1_024 ** 3, 1_024 ** 2, 1_024, 1]);
});
