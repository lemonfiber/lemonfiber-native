<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Api;

use function expect;
use function is_array;
use function it;

use Lemonfiber\Sdk\Envelope\Envelope;
use Modules\Kernel\Api\ATitle;
use Modules\Kernel\Api\Medium;
use Modules\Sdk\Api\Titles;

use function sprintf;

use Tests\Support\AnObstacleOnTheWire;
use Tests\Support\TheWordCarriedOut;
use Tests\Support\WhatTheContractAccepts;

/**
 * A stack's `title` envelope about a film, filed under `$medium`.
 *
 * @return array{api_version: int, kind: string, data: array<string, mixed>}
 */
function aTitleFiledAs(string $medium): array
{
    return ['api_version' => 1, 'kind' => 'title', 'data' => ['id' => 'ada-id', 'member' => 'ada', 'rehearsed' => false, 'title' => [
        'id' => 'f1', 'title' => 'Alien', 'medium' => $medium, 'year' => 1979, 'overview' => 'In space.', 'minutes' => null, 'genres' => ['Horror'],
        'certificate' => null, 'released' => null, 'seasons' => [], 'unlocated' => AnObstacleOnTheWire::saying('The front door has no certificate yet.'),
    ]]];
}

it('reads a medium this app has no word for as such, and the rest of the title beside it', function (): void {
    $title = Titles::in(new Envelope(1, 'title', aTitleFiledAs('from-a-newer-stack')['data']));

    expect($title->either(
        told: static fn(ATitle $told): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%s/%s/%s', $told->holding()->titled(), $told->holding()->medium()->value, $told->about())),
        absent: static fn(): TheWordCarriedOut => new TheWordCarriedOut('absent'),
        refused: static fn(): TheWordCarriedOut => new TheWordCarriedOut('refused'),
    )->said)->toBe(sprintf('Alien/%s/In space.', Medium::Something->value))
        ->and(WhatTheContractAccepts::complaintsAbout('TitleEnvelope', aTitleFiledAs('film')))->toBe([]);
});

it('reads a title and what it is about on one line each, however the stack broke them', function (): void {
    $sent = aTitleFiledAs('film')['data'];
    $sent = is_array($sent['title']) ? [...$sent, 'title' => [...$sent['title'], 'title' => "Alien\n  Resurrection", 'overview' => "In space.\r\n\r\nAgain."]] : [];

    expect(Titles::in(new Envelope(1, 'title', $sent))->either(
        told: static fn(ATitle $told): TheWordCarriedOut => new TheWordCarriedOut(sprintf('%s/%s', $told->holding()->titled(), $told->about())),
        absent: static fn(): TheWordCarriedOut => new TheWordCarriedOut('absent'),
        refused: static fn(): TheWordCarriedOut => new TheWordCarriedOut('refused'),
    )->said)->toBe('Alien Resurrection/In space. Again.');
});
