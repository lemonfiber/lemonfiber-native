<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AFindingSaysNothing;
use Modules\Kernel\Api\AServiceThatDidNotStayUp;
use Modules\Kernel\Api\HowAServiceFell;
use Modules\Kernel\Api\TheLastLines;
use Modules\Kernel\Api\TheServicesThatDidNotStayUp;

it('holds a service that did not stay up by its name, how it fell, its disk trimmed and what it wrote, and refuses a blank name', function (): void {
    $wrote = TheLastLines::these('disk is full');
    $service = AServiceThatDidNotStayUp::called('Radarr', HowAServiceFell::KeepsRestarting, ' nearly full ', $wrote);

    expect($service->name())->toBe('Radarr')
        ->and($service->how())->toBe(HowAServiceFell::KeepsRestarting)
        ->and($service->disk())->toBe('nearly full')
        ->and($service->wrote())->toBe($wrote)
        ->and([...TheServicesThatDidNotStayUp::of($service)])->toBe([$service])
        ->and(static fn(): AServiceThatDidNotStayUp => AServiceThatDidNotStayUp::called(' ', HowAServiceFell::Stopped, '', $wrote))->toThrow(AFindingSaysNothing::class, '`down.name`');
});
