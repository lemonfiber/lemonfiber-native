<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function hash;
use function it;
use function json_encode;

use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\MustNotLeaveThisProcess;

use function print_r;
use function serialize;
use function sprintf;
use function str_contains;

/** A word the links in this file carry, and which nothing else in it does. */
function theMarkOfAnInvitationsLinks(): string
{
    return hash('xxh128', 'an address to hand over');
}

/** An address with a join link carrying the mark. */
function anAddressWithItsLinks(): AnAddressToHand
{
    return AnAddressToHand::joinable(
        AnAddressToHand::at('http://loft.local:8096', ''),
        sprintf('lemonfiber://join?claim=%s', theMarkOfAnInvitationsLinks()),
    );
}

it('says nothing it holds where it is printed or encoded', function (): void {
    $address = anAddressWithItsLinks();

    expect(str_contains(print_r($address, return: true), theMarkOfAnInvitationsLinks()))->toBeFalse()
        ->and(str_contains(print_r($address->joining(), return: true), theMarkOfAnInvitationsLinks()))->toBeFalse()
        ->and($address->__debugInfo())->toBe(['address' => '(an address to hand over, hidden)'])
        ->and(json_encode($address))->toBe('{}');
});

it('refuses to be written down or read back', function (): void {
    expect(static fn(): string => serialize(anAddressWithItsLinks()))->toThrow(MustNotLeaveThisProcess::class)
        ->and(static function (): void {
            AnAddressToHand::none()->__unserialize([]);
        })->toThrow(MustNotLeaveThisProcess::class);
});
