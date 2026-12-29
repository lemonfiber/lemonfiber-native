<?php

declare(strict_types=1);

namespace Modules\Sdk\Tests\Internal;

use function expect;

use InvalidArgumentException;

use function it;

use Modules\Kernel\Api\TheRunsStillGoing;
use Modules\Kernel\Api\TheStepsUnsettled;
use Modules\Sdk\Internal\RunsStillGoingSent;
use Modules\Sdk\Internal\WhatFollowedSent;

use function sprintf;

use Tests\Support\AStepLeftUnsettled;

/** Each step read, as one line. */
function theStepsReadAs(TheStepsUnsettled $steps): string
{
    $said = '';

    foreach ($steps as $step) {
        $said .= sprintf('%s|%s|%s|%s;', $step->step(), $step->why(), $step->remedy()->action(), $step->remedy()->detail());
    }

    return $said;
}

/** Each run read, as one line. */
function theRunsReadAs(TheRunsStillGoing $runs): string
{
    $said = '';

    foreach ($runs as $run) {
        $said .= sprintf('%s|%s;', $run->service()->named(), $run->endedWith());
    }

    return $said;
}

it('reads each step after an act that did not come through, beside the guards, and none where the answer names none', function (): void {
    $refused = new InvalidArgumentException('refused');
    $sent = AStepLeftUnsettled::onTheWire();
    unset($sent[0]['remedy']);
    $sent[0]['remedy'] = ['action' => 'Look at the proxy'];
    $read = WhatFollowedSent::in(['unsettled' => [...AStepLeftUnsettled::onTheWire(), ...$sent], 'guards' => [['service' => 'decline', 'plugin' => 'plugin-decline', 'taken' => true]]], $refused, $refused);

    expect(theStepsReadAs($read->unsettled()))->toBe('the routes the proxy serves|The proxy did not answer.|Start the stack again|lemonfiber up;the routes the proxy serves|The proxy did not answer.|Look at the proxy|;')
        ->and($read->guards())->toHaveCount(1)
        ->and(theStepsReadAs(WhatFollowedSent::in([], $refused, $refused)->unsettled()))->toBe('');
});

it('refuses steps it cannot read in the words of the envelope they sit in', function (mixed $sent): void {
    $guards = new InvalidArgumentException('guards');
    $steps = new InvalidArgumentException('steps');

    expect(static fn(): TheStepsUnsettled => WhatFollowedSent::in(['unsettled' => $sent], $guards, $steps)->unsettled())->toThrow($steps);
})->with([
    'not a list' => ['the routes'],
    'not a table' => [['the routes']],
    'no step' => [[['why' => 'x', 'remedy' => ['action' => 'y']]]],
    'no reason' => [[['step' => 'x', 'remedy' => ['action' => 'y']]]],
    'no remedy' => [[['step' => 'x', 'why' => 'y']]],
    'a remedy that is not a table' => [[['step' => 'x', 'why' => 'y', 'remedy' => 'z']]],
    'a remedy with nothing to do' => [[['step' => 'x', 'why' => 'y', 'remedy' => ['action' => ' ']]]],
    'a detail that is not text' => [[['step' => 'x', 'why' => 'y', 'remedy' => ['action' => 'z', 'detail' => 3]]]],
]);

it('reads each scheduled run that goes on, none where the answer names none, and refuses one it cannot read', function (): void {
    $refused = new InvalidArgumentException('refused');

    expect(theRunsReadAs(RunsStillGoingSent::in(['still_going' => [['service' => 'recyclarr', 'stop' => 'docker stop a'], ['service' => 'configarr', 'stop' => 'docker stop b']]], $refused)))->toBe('recyclarr|docker stop a;configarr|docker stop b;')
        ->and(theRunsReadAs(RunsStillGoingSent::in([], $refused)))->toBe('');

    foreach (['recyclarr', ['recyclarr'], [['stop' => 'docker stop a']], [['service' => 'recyclarr']]] as $sent) {
        expect(static fn(): TheRunsStillGoing => RunsStillGoingSent::in(['still_going' => $sent], $refused))->toThrow($refused);
    }
});
