<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\ASetting;
use Modules\Kernel\Api\ASettingValue;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheServicesReadingIt;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Kernel\Api\WhatItIsFor;
use Modules\Kernel\Api\WhoseASettingIs;

it('says what a setting waited for is for once the stack describes it, with the spaces around it left off, still that setting', function (): void {
    $want = WhatAServiceWaitsFor::aSetting('vpn.provider', 'mullvad', 'pia');
    $described = $want->describedAs(WhatItIsFor::said(' Which VPN provider the tunnel signs in to. '));

    expect($want->description()->shown())->toBe('')
        ->and($described->description()->shown())->toBe('Which VPN provider the tunnel signs in to.')
        ->and($described->isTheSetting(ASetting::read('vpn.provider', WhoseASettingIs::theCores(), TheServicesReadingIt::these(), ASettingValue::nothing())))->toBeTrue();
});

it('describes neither a secret nor a service waited for', function (): void {
    expect(WhatAServiceWaitsFor::aSecret('vpn.key')->describedAs(WhatItIsFor::said('The key.'))->description()->shown())->toBe('')
        ->and(WhatAServiceWaitsFor::aService(ServiceId::called('gluetun'))->describedAs(WhatItIsFor::said('The guard.'))->description()->shown())->toBe('');
});
