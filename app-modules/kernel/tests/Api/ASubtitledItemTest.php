<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\ASubtitledItem;
use Modules\Kernel\Api\CuratorId;
use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\NotAWordToSend;

it('is sent where it is filed as a kind this app names, and refuses one it has no word for before anything is asked', function (): void {
    $film = ASubtitledItem::whole(KindOfTitle::Film, CuratorId::given(438631));

    expect($film->toBeSent())->toBe($film)
        ->and(static fn(): ASubtitledItem => ASubtitledItem::episode(KindOfTitle::Something, CuratorId::given(1399), 1, 2)->toBeSent())
        ->toThrow(NotAWordToSend::class, 'A kind of title this app has no word for was about to be asked for');
});
