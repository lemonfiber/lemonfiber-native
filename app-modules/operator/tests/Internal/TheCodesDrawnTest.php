<?php

declare(strict_types=1);

namespace Modules\Operator\Tests\Internal;

use function expect;
use function hash;
use function it;

use Modules\Kernel\Api\AnAddressToHand;
use Modules\Operator\Internal\TheCodesDrawn;

use function print_r;
use function sprintf;
use function str_contains;

use Tests\Support\Fakes\ACodeOfWhatItWasGiven;

it('counts the codes it drew where it is printed, and says nothing of what any carries', function (): void {
    $join = sprintf('lemonfiber://join?claim=%s', hash('xxh128', 'the codes drawn'));
    $address = AnAddressToHand::joinable(AnAddressToHand::at('http://loft.local:8096', ''), $join);
    $drawn = TheCodesDrawn::of(ACodeOfWhatItWasGiven::working(), $address, $address->joining());

    expect(str_contains(print_r($drawn, return: true), hash('xxh128', 'the codes drawn')))->toBeFalse()
        ->and($drawn->__debugInfo())->toBe(['drawn' => 2]);
});
