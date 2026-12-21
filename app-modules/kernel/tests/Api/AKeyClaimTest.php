<?php

declare(strict_types=1);

use Modules\Kernel\Api\AKeyClaim;
use Modules\Kernel\Api\AKeysName;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KeySaysNothing;
use Modules\Kernel\Api\MustNotLeaveThisProcess;

it('holds the link as the stack gave it, and when it lapses', function (): void {
    $claim = AKeyClaim::of(AKeysName::of('Home Assistant'), 'lemonfiber://key?claim=c1', AMomentAsWritten::byTheStack(1_791_925_800));

    expect($claim->name()->shown())->toBe('Home Assistant')
        ->and($claim->carried())->toBe('lemonfiber://key?claim=c1')
        ->and($claim->lapses()->read(read: static fn(Instant $at): Instant => $at, unreadable: static fn(): Instant => Instant::atEpochSeconds(0))->epochSeconds())->toBe(1791925800);
});

it('refuses a claim with no link to collect it by', function (): void {
    expect(static fn(): AKeyClaim => AKeyClaim::of(AKeysName::of('Home Assistant'), '  ', AMomentAsWritten::byTheStack(1_791_925_800)))
        ->toThrow(KeySaysNothing::class);
});

it('says nothing of its link where it is printed or encoded, and refuses to be written down or read back', function (): void {
    $link = sprintf('lemonfiber://key?claim=%s', hash('xxh128', 'a key claim printed'));
    $claim = AKeyClaim::of(AKeysName::of('Home Assistant'), $link, AMomentAsWritten::byTheStack(1_791_925_800));

    expect(str_contains(print_r($claim, return: true), $link))->toBeFalse()
        ->and($claim->__debugInfo())->toBe(['name' => 'Home Assistant', 'link' => '(a link that collects a key, hidden)'])
        ->and(json_encode($claim))->toBe('{}')
        ->and(static fn(): string => serialize($claim))->toThrow(MustNotLeaveThisProcess::class)
        ->and(static function () use ($claim): void {
            $claim->__unserialize([]);
        })->toThrow(MustNotLeaveThisProcess::class);
});
