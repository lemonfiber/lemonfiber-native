<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\AJobOnTheMachine;
use Modules\Kernel\Api\ARunStillGoing;
use Modules\Kernel\Api\AStepUnsettled;
use Modules\Kernel\Api\KeepingSaysNothing;
use Modules\Kernel\Api\Remedy;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheRunsStillGoing;
use Modules\Kernel\Api\TheStepsUnsettled;
use Modules\Kernel\Api\WhatBecameOfTheMovesInPlace;
use Modules\Kernel\Api\WhatFollowedSaysNothing;
use Modules\Kernel\Api\WhatFollowedTheAct;

it('holds a step that did not come through in the stack\'s words, and refuses one with nothing to say', function (): void {
    $remedy = Remedy::pointing('Start it again', 'lemonfiber up');
    $step = AStepUnsettled::said(' the routes ', ' It did not answer ', $remedy);

    expect([$step->step(), $step->why(), $step->remedy()])->toBe(['the routes', 'It did not answer', $remedy])
        ->and(static fn(): AStepUnsettled => AStepUnsettled::said(' ', 'why', $remedy))->toThrow(WhatFollowedSaysNothing::class, '`step`')
        ->and(static fn(): AStepUnsettled => AStepUnsettled::said('the routes', ' ', $remedy))->toThrow(WhatFollowedSaysNothing::class, '`why`');
});

it('holds a run that goes on with the command that ends it, and refuses a blank command', function (): void {
    $service = ServiceId::called('recyclarr');
    $run = ARunStillGoing::of($service, ' docker stop recyclarr-run ');

    expect([$run->service(), $run->endedWith()])->toBe([$service, 'docker stop recyclarr-run'])
        ->and(iterator_to_array(TheRunsStillGoing::these($run), preserve_keys: false))->toBe([$run])
        ->and(TheRunsStillGoing::these($run))->toHaveCount(1)
        ->and(static fn(): ARunStillGoing => ARunStillGoing::of($service, ' '))->toThrow(WhatFollowedSaysNothing::class, '`stop`');
});

it('says nothing followed an act until told', function (): void {
    $guards = WhatBecameOfTheMovesInPlace::none();
    $steps = TheStepsUnsettled::these(AStepUnsettled::said('the routes', 'It did not answer', Remedy::of('Start it again')));
    $followed = WhatFollowedTheAct::said($guards, $steps);

    expect([$followed->guards(), $followed->unsettled()])->toBe([$guards, $steps])
        ->and(WhatFollowedTheAct::nothing()->guards())->toHaveCount(0)
        ->and(WhatFollowedTheAct::nothing()->unsettled())->toHaveCount(0);
});

it('holds a job on the machine by its name and what it does, and refuses one that says neither', function (): void {
    $job = AJobOnTheMachine::said(' boot ', ' Starts the stack ', ' Another installation\'s ');

    expect([$job->name(), $job->what(), $job->whyKept()])->toBe(['boot', 'Starts the stack', 'Another installation\'s'])
        ->and(static fn(): AJobOnTheMachine => AJobOnTheMachine::said(' ', 'what', ''))->toThrow(KeepingSaysNothing::class, '`name`')
        ->and(static fn(): AJobOnTheMachine => AJobOnTheMachine::said('boot', ' ', ''))->toThrow(KeepingSaysNothing::class, '`what`');
});
