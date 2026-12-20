<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AChoice;
use Modules\Kernel\Api\WhatAChoiceNeeds;
use Modules\Kernel\Api\WhatItIsFor;

it('says nothing of what choosing it means until the stack describes it, then that with the spaces around it left off, keeping the rest', function (): void {
    $needs = WhatAChoiceNeeds::holding('vpn.type', 'wireguard');
    $choice = AChoice::of('mullvad', $needs, open: false);
    $described = $choice->describedAs(WhatItIsFor::said(" Mullvad, over WireGuard.\n"));

    expect($choice->description()->shown())->toBe('')
        ->and($described->description()->shown())->toBe('Mullvad, over WireGuard.')
        ->and([$described->value(), $described->needs(), $described->isOpenNow()])->toBe(['mullvad', $needs, false]);
});
