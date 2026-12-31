<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\HowAServiceFell;

it('says a service that was not certain yet in words of its own, apart from restarting and from failed', function (): void {
    $said = array_map(static fn(HowAServiceFell $how): string => $how->saidOnTheScreen(), HowAServiceFell::cases());

    expect($said)->toBe(['health.fell.keeps_restarting', 'health.fell.stopped', 'health.fell.undecided', 'health.fell.something']);
});
