<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\AKeyForAnApp;
use Modules\Kernel\Api\AKeysName;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\NotAWordToSend;
use Modules\Kernel\Api\WhatAKeyAdmits;
use Modules\Kernel\Api\WhatAKeyIsFor;
use Modules\Kernel\Api\WhereAKeyStands;

use function sprintf;

use Tests\Support\TheWordCarriedOut;

/** A key admitting as given, standing active. */
function anActiveKeyAdmitting(WhatAKeyAdmits $admits): AKeyForAnApp
{
    return AKeyForAnApp::listed(AKeysName::of('den'), $admits, WhatAKeyIsFor::HomeAssistant, WhereAKeyStands::Active, AMomentAsWritten::of(''), AMomentAsWritten::of(''), memberMinted: false);
}

it('offers revoking and minting a key in every scope it reads, and neither in one it has no word for', function (): void {
    $named = [WhatAKeyAdmits::reading(), WhatAKeyAdmits::acting(), WhatAKeyAdmits::aMembersOwn('Sanne')];

    expect(array_map(static fn(WhatAKeyAdmits $admits): bool => $admits->isOffered(), $named))->toBe([true, true, true])
        ->and(array_map(static fn(WhatAKeyAdmits $admits): bool => anActiveKeyAdmitting($admits)->mayBeRevoked(), $named))->toBe([true, true, true])
        ->and(WhatAKeyAdmits::something()->isOffered())->toBeFalse()
        ->and(anActiveKeyAdmitting(WhatAKeyAdmits::something())->mayBeRevoked())->toBeFalse()
        ->and(WhatAKeyAdmits::something()->either(
            reading: static fn(): TheWordCarriedOut => new TheWordCarriedOut('read'),
            acting: static fn(): TheWordCarriedOut => new TheWordCarriedOut('act'),
            member: static fn(string $member): TheWordCarriedOut => new TheWordCarriedOut($member),
            something: static fn(): TheWordCarriedOut => new TheWordCarriedOut('something'),
        )->said)->toBe('something');
});

it('writes every scope it reads to be asked with, and refuses to write one it has no word for', function (): void {
    $asked = static fn(WhatAKeyAdmits $admits): string => $admits->asked(
        reading: static fn(): TheWordCarriedOut => new TheWordCarriedOut('read'),
        acting: static fn(): TheWordCarriedOut => new TheWordCarriedOut('act'),
        member: static fn(string $member): TheWordCarriedOut => new TheWordCarriedOut(sprintf('member:%s', $member)),
    )->said;

    expect([$asked(WhatAKeyAdmits::reading()), $asked(WhatAKeyAdmits::acting()), $asked(WhatAKeyAdmits::aMembersOwn('Sanne'))])->toBe(['read', 'act', 'member:Sanne'])
        ->and(static fn(): string => $asked(WhatAKeyAdmits::something()))->toThrow(NotAWordToSend::class, 'scope');
});
