<?php

declare(strict_types=1);

namespace Modules\Operator\Tests\Internal\Presenters;

use function expect;
use function hash;
use function it;

use Modules\Design\Api\ATap;
use Modules\Kernel\Api\ASigner;
use Modules\Kernel\Api\AtAGlance;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\TheSigners;
use Modules\Operator\Internal\Presenters\HowTheSignersRead;

use function trim;

it('draws each key named as a line of its own, with a tap that takes back the one in its place and names it', function (): void {
    $pem = "-----BEGIN PUBLIC KEY-----\nMFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAE\nq1w2e3r4t5y6u7i8o9p0==\n-----END PUBLIC KEY-----\n";
    $shown = new HowTheSignersRead()->these(TheSigners::of(ASigner::aKey($pem), ASigner::anIdentity('https://issuer', 'repo:o/r', 'o/r')));

    expect($shown)->toHaveCount(2)
        ->and($shown[0]->said)->toBe('plugins.keys.a_key')
        ->and($shown[0]->filling)->toBe(['key' => trim($pem)])
        ->and($shown[0]->forget)->toBe(ATap::calling('forgetTheKey', 0)->written())
        ->and([$shown[0]->forgetSaid, $shown[0]->forgetFilling])->toBe(['plugins.keys.forget_the_key', ['glance' => AtAGlance::of(Fingerprint::of(hash('sha256', 'MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAEq1w2e3r4t5y6u7i8o9p0==')))->shown()]])
        ->and(new HowTheSignersRead()->these(TheSigners::of(ASigner::aKey("  MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAE\r\nq1w2e3r4t5y6u7i8o9p0==  ")))[0]->forgetFilling)->toBe($shown[0]->forgetFilling)
        ->and($shown[1]->said)->toBe('plugins.keys.an_identity')
        ->and($shown[1]->filling)->toBe(['subject' => 'repo:o/r', 'issuer' => 'https://issuer', 'repository' => 'o/r'])
        ->and($shown[1]->forget)->toBe(ATap::calling('forgetTheKey', 1)->written())
        ->and([$shown[1]->forgetSaid, $shown[1]->forgetFilling])->toBe(['plugins.keys.forget_the_identity', ['subject' => 'repo:o/r', 'issuer' => 'https://issuer']])
        ->and(new HowTheSignersRead()->these(TheSigners::of()))->toBe([]);
});
