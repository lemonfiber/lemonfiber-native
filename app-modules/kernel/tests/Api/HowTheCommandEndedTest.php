<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\HowTheCommandEnded;

it('says a command succeeded, or failed with the last lines it wrote', function (): void {
    $failed = HowTheCommandEnded::failed(" no such image\n");

    expect([$failed->hasFailed(), $failed->wrote()])->toBe([true, 'no such image'])
        ->and([HowTheCommandEnded::succeeded()->hasFailed(), HowTheCommandEnded::succeeded()->wrote()])->toBe([false, '']);
});
