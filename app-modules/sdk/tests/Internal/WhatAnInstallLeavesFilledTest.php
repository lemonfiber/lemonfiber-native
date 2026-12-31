<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function expect;
use function it;

use Modules\Kernel\Api\PluginLines;
use Modules\Sdk\Internal\WhatAnInstallLeavesFilled;

use function sprintf;

it('reads which service goes on filling what, and whether it runs only where the stack said', function (): void {
    $row = ['capability' => 'transcode', 'filler' => ['service' => 'unmanic', 'called' => 'Unmanic'], 'candidate' => ['service' => 'tdarr', 'called' => 'Tdarr']];
    $read = [];

    foreach (WhatAnInstallLeavesFilled::in(['standing_by' => [[...$row, 'running' => true], [...$row, 'running' => false], [...$row, 'running' => null], $row]]) as $one) {
        $read[] = sprintf('%s|%s|%s|%s', $one->capability()->named(), $one->filler(), $one->candidate(), $one->runs()->name);
    }

    expect($read)->toBe(['transcode|Unmanic|Tdarr|Runs', 'transcode|Unmanic|Tdarr|DoesNotRun', 'transcode|Unmanic|Tdarr|NotSaid', 'transcode|Unmanic|Tdarr|NotSaid']);
});

it('reads what fills a contested capability until somebody chooses, and nothing where nothing does', function (array $row, string $now, bool $goesOn): void {
    $contest = WhatAnInstallLeavesFilled::contest(['capability' => 'streams.guard', 'by' => 'jellyfin', ...$row], PluginLines::none(), 0);

    expect($contest->now())->toBe($now)
        ->and($contest->goesOn())->toBe($goesOn);
})->with([
    'a guard that goes on' => [['goes_on' => true, 'now' => ['service' => 'guard', 'called' => 'The guard']], 'The guard', true],
    'a service that stops being asked' => [['goes_on' => false, 'now' => ['service' => 'unmanic', 'called' => 'Unmanic']], 'Unmanic', false],
    'nothing, said' => [['goes_on' => false, 'now' => null], '', false],
    'nothing, left out' => [['goes_on' => false], '', false],
]);
