<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function array_map;
use function expect;
use function it;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\APartWay;
use Modules\Kernel\Api\Medium;
use Modules\Sdk\Api\WhereTheyLeftOff;

use function sprintf;

use Tests\Support\AnObstacleOnTheWire;
use Tests\Support\WhatTheContractAccepts;

/**
 * A stack's `part-way` envelope: a film filed under `$medium`, and an episode.
 *
 * @return array{api_version: int, kind: string, data: array<string, mixed>}
 */
function partWayThroughOneFiledAs(string $medium): array
{
    $unlocated = AnObstacleOnTheWire::saying('The front door has no certificate yet.');

    return ['api_version' => 1, 'kind' => 'part-way', 'data' => ['available' => true, 'findings' => [], 'id' => 'ada-id', 'member' => 'ada', 'rehearsed' => false, 'part_way' => [
        ['id' => 'a1', 'title' => 'Alien', 'medium' => $medium, 'position' => 1_200, 'unlocated' => $unlocated],
        ['id' => 'e1', 'title' => 'Failure\'s Contagious', 'medium' => 'episode', 'position' => 61, 'unlocated' => $unlocated],
    ]]];
}

it('reads a medium this app has no word for as such, and everything else they were part-way through beside it', function (): void {
    $partWay = WhereTheyLeftOff::in(new Envelope(1, 'part-way', partWayThroughOneFiledAs('from-a-newer-stack')['data']));

    expect(array_map(static fn(APartWay $one): string => sprintf('%s/%s/%d', $one->holding()->titled(), $one->holding()->medium()->value, $one->reached()->seconds()), [...$partWay]))
        ->toBe([sprintf('Alien/%s/1200', Medium::Something->value), 'Failure\'s Contagious/episode/61'])
        ->and(WhatTheContractAccepts::complaintsAbout('PartWayEnvelope', partWayThroughOneFiledAs('film')))->toBe([]);
});
