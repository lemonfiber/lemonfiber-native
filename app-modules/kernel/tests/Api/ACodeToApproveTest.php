<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function hash;
use function it;

use Modules\Kernel\Api\ACodeToApprove;
use Modules\Kernel\Api\AWaitingCode;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\TheDoorSaysNothing;

use function print_r;
use function str_contains;

use Tests\Support\WhatTheAppWasHanded;

it('holds the code, the page to approve it at, when it lapses and its handle', function (): void {
    $code = ACodeToApprove::issued('ABCD', 'https://approve.example/link', Instant::atEpochSeconds(90), AWaitingCode::answered('a-handle'));

    expect([$code->code, $code->approveAt->url(), $code->approveAt->caution(), $code->lapses->epochSeconds(), $code->waiting->forTheExchange()])
        ->toBe(['ABCD', 'https://approve.example/link', '', 90, 'a-handle']);
});

it('refuses a code that says nothing, or nowhere to approve it', function (string $code, string $at): void {
    expect(static fn(): ACodeToApprove => ACodeToApprove::issued($code, $at, Instant::atEpochSeconds(90), AWaitingCode::answered('a-handle')))
        ->toThrow(TheDoorSaysNothing::class);
})->with([
    'no code' => [' ', 'https://approve.example/link'],
    'nowhere to approve it' => ['ABCD', ' '],
]);

it('says nothing of its code where it is printed', function (): void {
    $code = ACodeToApprove::issued(hash('xxh128', 'a code printed'), 'https://approve.example/link', Instant::atEpochSeconds(90), AWaitingCode::answered('a-handle'));

    expect(str_contains(print_r($code, return: true), hash('xxh128', 'a code printed')))->toBeFalse()
        ->and($code->__debugInfo())->toBe(['code' => '(a sign-in code, hidden)', 'lapses' => 90]);
});

it('leaves the code out of the refusal of a code with nowhere to approve it', function (): void {
    $thrown = null;

    try {
        ACodeToApprove::issued(hash('xxh128', 'a code refused'), ' ', Instant::atEpochSeconds(90), AWaitingCode::answered('a-handle'));
    } catch (TheDoorSaysNothing $refused) {
        $thrown = $refused;
    }

    expect($thrown)->toBeInstanceOf(TheDoorSaysNothing::class)
        ->and(!$thrown instanceof TheDoorSaysNothing || str_contains(WhatTheAppWasHanded::on($thrown), hash('xxh128', 'a code refused')))->toBeFalse();
});
