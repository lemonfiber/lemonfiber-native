<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\PluginSaysNothing;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\WhatAProofCameTo;
use Modules\Kernel\Api\WhatAProofSays;

it('is asked of no service until told which, and keeps everything else when it is', function (): void {
    $proof = AProof::of('answers', 'It answers on its port', 'GET /ping', ' It is up ', WhatAProofCameTo::passed());
    $asked = $proof->askedOf(ServiceId::called('sonarr'));

    expect($proof->service())->toBe('')
        ->and($asked->service())->toBe('sonarr')
        ->and([$asked->proof(), $asked->establishes(), $asked->asks(), $asked->why()])->toBe(['answers', 'It answers on its port', 'GET /ping', 'It is up'])
        ->and($asked->cameTo()->says())->toBe(WhatAProofSays::Passed);
});

it('refuses a proof with no id, claim or question', function (string $proof, string $establishes, string $asks): void {
    expect(static fn(): AProof => AProof::of($proof, $establishes, $asks, '', WhatAProofCameTo::notAsked()))
        ->toThrow(PluginSaysNothing::class);
})->with([
    'no id' => [' ', 'It answers', 'GET /ping'],
    'no claim' => ['answers', ' ', 'GET /ping'],
    'no question' => ['answers', 'It answers', ' '],
]);

it('keeps a proof a mark names with no question beside it, and refuses one with no id or claim', function (): void {
    $marked = AProof::marked('answers', 'It answers on its port', WhatAProofCameTo::passed());

    expect([$marked->proof(), $marked->establishes(), $marked->asks(), $marked->why()])->toBe(['answers', 'It answers on its port', '', ''])
        ->and(static fn(): AProof => AProof::marked(' ', 'It answers', WhatAProofCameTo::passed()))->toThrow(PluginSaysNothing::class)
        ->and(static fn(): AProof => AProof::marked('answers', ' ', WhatAProofCameTo::passed()))->toThrow(PluginSaysNothing::class);
});
