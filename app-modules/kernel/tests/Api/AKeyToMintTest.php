<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AKeysName;
use Modules\Kernel\Api\AKeyToMint;
use Modules\Kernel\Api\NotAWordToSend;
use Modules\Kernel\Api\WhatAKeyAdmits;
use Modules\Kernel\Api\WhatAKeyIsFor;

use function sprintf;

it('refuses to mint a key in a scope or for a purpose it has no word for', function (WhatAKeyAdmits $admits, WhatAKeyIsFor $for, string $what): void {
    expect(static fn(): AKeyToMint => AKeyToMint::of(AKeysName::of('den'), $admits, $for))->toThrow(NotAWordToSend::class, sprintf('A %s this app has no word for', $what));
})->with([
    'a scope' => [WhatAKeyAdmits::something(), WhatAKeyIsFor::HomeAssistant, 'scope'],
    'a purpose' => [WhatAKeyAdmits::reading(), WhatAKeyIsFor::Something, 'purpose'],
]);
