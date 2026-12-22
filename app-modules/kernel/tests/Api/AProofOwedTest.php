<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AProofOwed;
use Modules\Kernel\Api\PluginSaysNothing;
use Modules\Kernel\Api\TheProofsOwed;

it('holds a proof owed by its id, with the title and service its declared proof gives, trimmed', function (): void {
    $owed = AProofOwed::of(' answers ', ' The API answers its key ', ' tdarr ');

    expect([$owed->proof(), $owed->title(), $owed->service()])->toBe(['answers', 'The API answers its key', 'tdarr']);
});

it('holds a proof owed by its id alone where nothing declares it', function (): void {
    $owed = AProofOwed::of('contract', '', '');

    expect([$owed->proof(), $owed->title(), $owed->service()])->toBe(['contract', '', '']);
});

it('refuses a proof owed with a blank id', function (): void {
    expect(static fn(): AProofOwed => AProofOwed::of(' ', 'The API answers its key', 'tdarr'))
        ->toThrow(PluginSaysNothing::class, '`owed`');
});

it('keeps every proof owed in the stack\'s order, and none where nothing is owed', function (): void {
    $one = AProofOwed::of('runs', '', '');
    $two = AProofOwed::of('answers', '', '');

    expect(iterator_to_array(TheProofsOwed::of($one, $two), preserve_keys: false))->toBe([$one, $two])
        ->and(TheProofsOwed::of($one, $two))->toHaveCount(2)
        ->and(TheProofsOwed::of())->toHaveCount(0);
});
