<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\WhereAPhoneKeyLives;

it('tells the places a phone keeps a key from the places only a browser\'s authenticator does', function (): void {
    $onAPhone = [];

    foreach (WhereAPhoneKeyLives::cases() as $lives) {
        $onAPhone[$lives->value] = $lives->isOnAPhone();
    }

    expect($onAPhone)->toBe([
        'strongbox' => true,
        'enclave' => true,
        'tee' => true,
        'security-key' => false,
        'platform' => false,
        'something' => false,
    ]);
});
