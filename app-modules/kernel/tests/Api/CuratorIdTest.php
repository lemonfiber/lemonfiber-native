<?php

declare(strict_types=1);

use Modules\Kernel\Api\CuratorId;
use Modules\Kernel\Api\CuratorIdIsBlank;

it('keeps an id as the curator gave it, a number a number and text text', function (string|int $id): void {
    expect(CuratorId::given($id)->asGiven())->toBe($id);
})->with([7, 0, '7', 'tt0111161', ' 7 ']);

it('writes a number and the text that spells it as two words in a key', function (): void {
    expect(CuratorId::given(7)->inAKey())->toBe('7')
        ->and(CuratorId::given('7')->inAKey())->toBe('"7"')
        ->and(CuratorId::given('tt0111161')->inAKey())->toBe('"tt0111161"');
});

it('refuses a blank id, which nothing could be asked for by', function (string $blank): void {
    expect(fn(): CuratorId => CuratorId::given($blank))->toThrow(CuratorIdIsBlank::class, 'arrived blank');
})->with(['', '  ']);
