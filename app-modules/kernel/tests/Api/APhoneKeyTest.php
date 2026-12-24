<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function array_combine;
use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\AKeysName;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\APhoneKey;
use Modules\Kernel\Api\APhoneKeysName;
use Modules\Kernel\Api\KeySaysNothing;
use Modules\Kernel\Api\WhereAPhoneKeyLives;

it('refuses a phone key with a blank name, and keeps one as the stack wrote it', function (): void {
    expect(static fn(): APhoneKeysName => APhoneKeysName::of(' '))->toThrow(KeySaysNothing::class, 'name')
        ->and(APhoneKeysName::of('Galaxy A51 · 7f3a')->shown())->toBe('Galaxy A51 · 7f3a');
});

it('refuses a key or a phone key named by no path segment, which revoking it could not name', function (string $name): void {
    expect(static fn(): APhoneKeysName => APhoneKeysName::of($name))->toThrow(KeySaysNothing::class, 'name')
        ->and(static fn(): AKeysName => AKeysName::of($name))->toThrow(KeySaysNothing::class, 'name');
})->with([
    'a dot segment' => ['.'],
    'a step up' => ['..'],
]);

it('makes a key with a phone key wherever it lives in a word this app reads, and not where it lives somewhere it has no word for', function (): void {
    $offered = array_map(
        static fn(WhereAPhoneKeyLives $lives): bool => APhoneKey::standing(APhoneKeysName::of('Galaxy A51 · 7f3a'), $lives, AMomentAsWritten::byTheStack(1_791_925_200), AMomentAsWritten::unwritten())->isOffered(),
        WhereAPhoneKeyLives::cases(),
    );

    expect($offered)->toHaveCount(6)
        ->and(array_combine(array_map(static fn(WhereAPhoneKeyLives $lives): string => $lives->name, WhereAPhoneKeyLives::cases()), $offered))->toBe([
            'StrongBox' => true, 'Enclave' => true, 'TrustedEnvironment' => true, 'SecurityKey' => true, 'Platform' => true, 'Something' => false,
        ]);
});
