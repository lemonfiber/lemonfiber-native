<?php

declare(strict_types=1);

namespace Modules\Operator\Tests\Internal\Presenters;

use function array_map;
use function expect;
use function it;

use Modules\Kernel\Api\AConnection;
use Modules\Kernel\Api\HowAConnectionEnded;
use Modules\Kernel\Api\TheConnections;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatItWouldBreak;
use Modules\Kernel\Api\WhereAConnectionStands;
use Modules\Operator\Internal\Presenters\HowAConnectionReads;
use Modules\Operator\Internal\ViewModels\AConnectionAsShown;

it('draws a restart with what it left as it was, and a restart that left nothing named with nothing', function (): void {
    $reads = new HowAConnectionReads();
    $left = $reads->one(AConnection::of('gluetun in front of qbittorrent', WhatItWouldBreak::nothing(), HowAConnectionEnded::restarted('sabnzbd was left as it was')));
    $nothing = $reads->one(AConnection::of('gluetun in front of transmission', WhatItWouldBreak::nothing(), HowAConnectionEnded::restarted('')));

    expect([$left->stateSaid, $left->left])->toBe(['stacks.wiring.state.restarted', 'sabnzbd was left as it was'])
        ->and($nothing->left)->toBe('');
});

it('draws a state this app has no word for as no word, with the rest as the stack gave it', function (): void {
    $shown = new HowAConnectionReads()->one(AConnection::of('traefik in front of jellyfin', WhatItWouldBreak::warning('Nothing reaches it', 'Free the port'), HowAConnectionEnded::plainly(WhereAConnectionStands::Something)));

    expect($shown)->toEqual(new AConnectionAsShown(
        connection: 'traefik in front of jellyfin',
        stateSaid: TheWordsForSomethingElse::SAID,
        said: '',
        ours: '',
        yours: '',
        credential: '',
        cure: '',
        breakage: 'Nothing reaches it',
        remediation: 'Free the port',
        leftAloneByDeclaration: false,
        left: '',
    ));
});

it('draws every connection in the stack\'s order, and none where there are none', function (): void {
    $connections = TheConnections::these(
        AConnection::of('A', WhatItWouldBreak::nothing(), HowAConnectionEnded::plainly(WhereAConnectionStands::Wired)),
        AConnection::of('B', WhatItWouldBreak::nothing(), HowAConnectionEnded::failed('401 Unauthorized')),
    );

    expect(array_map(static fn(AConnectionAsShown $shown): string => $shown->stateSaid, new HowAConnectionReads()->these($connections)))
        ->toBe(['stacks.wiring.state.wired', 'stacks.wiring.state.failed'])
        ->and(new HowAConnectionReads()->these(TheConnections::these()))->toBe([]);
});
