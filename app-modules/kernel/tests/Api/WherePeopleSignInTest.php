<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AnAddressToHand;
use Modules\Kernel\Api\InvitationSaysNothing;
use Modules\Kernel\Api\WherePeopleSignIn;

it('says in the stack\'s words where people make their account, and refuses a blank sentence', function (): void {
    $there = WherePeopleSignIn::there('People sign in to Navidrome itself.', AnAddressToHand::none());

    expect([$there->isByInvitation(), $there->said()])->toBe([false, 'People sign in to Navidrome itself.'])
        ->and(static fn(): WherePeopleSignIn => WherePeopleSignIn::there(' ', AnAddressToHand::none()))->toThrow(InvitationSaysNothing::class);
});

it('says nothing where people are invited', function (): void {
    expect([WherePeopleSignIn::byInvitation()->isByInvitation(), WherePeopleSignIn::byInvitation()->said()])->toBe([true, '']);
});
