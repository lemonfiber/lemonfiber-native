<?php

declare(strict_types=1);

namespace Tests\Feature;

use function __;
use function array_filter;
use function array_values;
use function expect;
use function in_array;
use function it;

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\Form;
use Modules\Kernel\Api\Forms;
use Modules\Kernel\Api\HowItHasBeenWaking;
use Modules\Kernel\Api\HowItIsHosted;
use Modules\Kernel\Api\HowItWakes;
use Modules\Kernel\Api\HowLongAgo;
use Modules\Kernel\Api\HowTheHandoverWent;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheFilesTouched;
use Modules\Kernel\Api\Unattended;
use Modules\Kernel\Api\WhatAnInstallDoes;
use Modules\Kernel\Api\WhatKeepsItRunning;
use Modules\Kernel\Api\WhatRunsUnattended;
use Modules\Kernel\Api\WhatTheHandoverDid;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\WhatKeepsRunningHere;

use function sprintf;
use function str_repeat;

use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatHosts;
use Tests\Support\Fakes\AStackThatSupervises;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatAMachineRuns;
use Tests\Support\WhatTheDeviceWouldDraw;

use function trans_choice;

/** The moment these screens are read at, in seconds. */
const A_JOB_IS_LOOKED_AT = 1_790_150_000;

/** One command as it stands, waking as a case says. */
function aJobKept(string $name, HowItIsHosted $standing, HowItWakes $state, ?int $lastHoursAgo = null): Unattended
{
    $last = $lastHoursAgo === null ? WhenItSays::unsaid() : WhenItSays::at(Instant::atEpochSeconds(A_JOB_IS_LOOKED_AT - $lastHoursAgo * 3600));

    return Unattended::called($name, sprintf('lemonfiber %s', $name), 'does its work', $standing)->waking(HowItHasBeenWaking::told($state, $last));
}

/** The guard on the data drive, late for three hours, whose last try an hour ago came to nothing. */
function theLateGuard(): Unattended
{
    $told = HowItHasBeenWaking::told(HowItWakes::Late, WhenItSays::at(Instant::atEpochSeconds(A_JOB_IS_LOOKED_AT - 3 * 3600)));

    return aJobKept('watch', HowItIsHosted::Hosted, HowItWakes::Late)
        ->waking(HowItHasBeenWaking::comingToNothing($told, Instant::atEpochSeconds(A_JOB_IS_LOOKED_AT - 3600), 'the drive did not answer'))
        ->guarding(Forms::these(Form::called('library'), Form::called('tv')));
}

function theScreenKeeping(AStackThatHosts $hosting, ?AStackThatSupervises $supervising = null): WhatKeepsRunningHere
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $screen = new WhatKeepsRunningHere($hosting, $keychain, $supervising ?? AStackThatSupervises::withNothingRunning()->declaring(WhatAMachineRuns::libraryAndFull()), AroundThePhone::holding(StacksInMemory::holding($stack)), new AppsSettingsThatOpen(), AroundThePhone::listening(), FrozenClock::at(Instant::atEpochSeconds(A_JOB_IS_LOOKED_AT)));
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

/** A machine keeping these, whose next install did not start the command. */
function aMachineKeeping(Unattended ...$commands): AStackThatHosts
{
    return AStackThatHosts::with(
        WhatRunsUnattended::keptBy(WhatKeepsItRunning::Launchd, ...$commands),
        HowTheHandoverWent::did(WhatTheHandoverDid::installingWithNowhereSaid('watch', rehearsed: false, started: false, standing: HowItIsHosted::Stopped, touched: TheFilesTouched::these())),
    );
}

it('says a late job is late before where it stands, when it last did its work, and why the last try came to nothing', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theScreenKeeping(aMachineKeeping(theLateGuard())))->said();

    expect($said)->toContain(
        trans_choice('stacks.stopped_working', 1),
        __('stacks.wakes.last_completed', ['ago' => trans_choice(HowLongAgo::Hours->saidOnTheScreen(), 3)]),
        __('stacks.wakes.missed', ['ago' => trans_choice(HowLongAgo::Hours->saidOnTheScreen(), 1), 'why' => 'the drive did not answer']),
        __('stacks.wakes.guards', ['forms' => 'library, tv']),
    )
        ->and(array_values(array_filter($said, static fn(string $line): bool => in_array($line, [__('stacks.wakes.late'), __('stacks.hosting.hosted')], strict: true))))
        ->toBe([__('stacks.wakes.late'), __('stacks.hosting.hosted')]);
});

it('says a state that cannot be told, or that this app has no word for, as not known and never as on time', function (HowItWakes $state): void {
    $said = WhatTheDeviceWouldDraw::by(theScreenKeeping(aMachineKeeping(aJobKept('metrics', HowItIsHosted::Hosted, $state))))->said();

    expect($said)->toContain(__('stacks.wakes.unknown'), __('stacks.wakes.never'))
        ->and($said)->not->toContain(__('stacks.wakes.on-time'))
        ->and($said)->not->toContain(__('stacks.wakes.late'));
})->with([[HowItWakes::Unknown], [HowItWakes::Something]]);

it('adds nothing about waking to a command the stack says nothing of', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theScreenKeeping(aMachineKeeping(Unattended::called('boot', 'lemonfiber up', 'brings it back', HowItIsHosted::Hosted))))->said();

    foreach (['on-time', 'late', 'unknown', 'never'] as $line) {
        expect($said)->not->toContain(__(sprintf('stacks.wakes.%s', $line)));
    }
});

it('offers what handing a command over does as it stands', function (Unattended $command, WhatAnInstallDoes $offered): void {
    $offers = WhatTheDeviceWouldDraw::by(theScreenKeeping(aMachineKeeping($command)))->offers();

    foreach ([WhatAnInstallDoes::Keeps, WhatAnInstallDoes::Starts, WhatAnInstallDoes::Restarts] as $doing) {
        $label = __($doing->offeredOnTheScreen(), ['name' => $command->name()]);

        $doing === $offered ? expect($offers)->toContain($label) : expect($offers)->not->toContain($label);
    }
})->with([
    'on time' => [fn(): Unattended => aJobKept('metrics', HowItIsHosted::Hosted, HowItWakes::OnTime, 1), WhatAnInstallDoes::Keeps],
    'late' => [fn(): Unattended => aJobKept('metrics', HowItIsHosted::Hosted, HowItWakes::Late, 9), WhatAnInstallDoes::Restarts],
    'not running' => [fn(): Unattended => aJobKept('metrics', HowItIsHosted::Stopped, HowItWakes::Late, 9), WhatAnInstallDoes::Starts],
    'its program gone' => [fn(): Unattended => Unattended::orphaned('metrics', 'lemonfiber metrics', 'does its work', '/gone'), WhatAnInstallDoes::Starts],
    'not installed' => [fn(): Unattended => Unattended::called('metrics', 'lemonfiber metrics', 'does its work', HowItIsHosted::NotHosted), WhatAnInstallDoes::Keeps],
]);

it('asks before it starts the guard again, naming its forms and that the drive is unguarded, and says where it did not start', function (): void {
    $hosting = aMachineKeeping(theLateGuard());
    $screen = theScreenKeeping($hosting);
    $screen->wouldInstall('watch');
    $asked = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($asked)->toContain(
        __('stacks.handing_over_asked.restart', ['name' => 'watch']),
        __('stacks.handing_over_means.restart', ['name' => 'watch']),
        __('stacks.wakes.goes_on_guarding', ['forms' => 'library, tv']),
        __('stacks.wakes.unguarded'),
    )
        ->and($hosting->told())->toBe([]);

    $screen->agree();

    expect($hosting->told())->toHaveCount(1)
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(__('stacks.handed_over.not_started'));
});

it('says the drive is unguarded only where the guard is stopped first', function (Unattended $command, bool $removing): void {
    $screen = theScreenKeeping(aMachineKeeping($command));
    $removing ? $screen->wouldRemove($command->name()) : $screen->wouldInstall($command->name());

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->not->toContain(__('stacks.wakes.unguarded'));
})->with([
    'another late job' => [fn(): Unattended => aJobKept('metrics', HowItIsHosted::Hosted, HowItWakes::Late), false],
    'a guard that is not running' => [fn(): Unattended => aJobKept('watch', HowItIsHosted::Stopped, HowItWakes::Late)->guarding(Forms::these(Form::called('tv'))), false],
    'taking the guard back' => [fn(): Unattended => theLateGuard()->guarding(Forms::these(Form::called('tv'))), true],
]);

/** The guard on the data drive, not installed on this machine yet. */
function theGuardNeverInstalled(): Unattended
{
    return Unattended::called('watch', 'lemonfiber watch', 'stops the stack when the data drive goes', HowItIsHosted::NotHosted)->installedWithForms();
}

/** @return list<list<string>> the forms each handing over was sent with */
function theFormsSentWith(AStackThatHosts $hosting): array
{
    $sent = [];

    foreach ($hosting->told() as $agreed) {
        $named = [];

        foreach ($agreed->forms() as $form) {
            $named[] = $form->named();
        }

        $sent[] = $named;
    }

    return $sent;
}

it('asks which forms a guard stops before it is first installed, and sends those named', function (): void {
    $hosting = aMachineKeeping(theGuardNeverInstalled());
    $screen = theScreenKeeping($hosting);
    $screen->wouldInstall('watch');
    $unnamed = WhatTheDeviceWouldDraw::by($screen);
    $screen->agree();
    $screen->choose('library');
    $named = WhatTheDeviceWouldDraw::by($screen);

    expect($unnamed->said())->toContain(__('stacks.guard.which_forms'))
        ->and($unnamed->offers())->toContain(__('stacks.guard.name', ['form' => 'library']))
        ->and($unnamed->offers())->not->toContain(__('health.go_ahead'))
        ->and($hosting->told())->toBe([])
        ->and($named->offers())->toContain(__('health.go_ahead'));

    $screen->agree();

    expect(theFormsSentWith($hosting))->toBe([['library']]);
});

it('asks for no forms where the guard is installed and keeps its own, nor for a command that takes none', function (Unattended $command): void {
    $hosting = aMachineKeeping($command);
    $screen = theScreenKeeping($hosting);
    $screen->wouldInstall($command->name());
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->agree();

    expect($drawn->said())->not->toContain(__('stacks.guard.which_forms'))
        ->and($drawn->offers())->toContain(__('health.go_ahead'))
        ->and(theFormsSentWith($hosting))->toBe([[]]);
})->with([
    'a guard that is late' => fn(): Unattended => theLateGuard()->installedWithForms(),
    'a command that takes none' => fn(): Unattended => Unattended::called('upkeep', 'lemonfiber upkeep', 'does its work', HowItIsHosted::NotHosted),
]);

it('offers no yes where the forms cannot be listed, and says what stood in the way', function (): void {
    $hosting = aMachineKeeping(theGuardNeverInstalled());
    $screen = theScreenKeeping($hosting, AStackThatSupervises::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)));
    $screen->wouldInstall('watch');
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->agree();

    expect($drawn->said())->toContain(__('connection.no_answer'))
        ->and($drawn->offers())->not->toContain(__('health.go_ahead'))
        ->and($drawn->offers())->toContain(__('health.never_mind'))
        ->and($hosting->told())->toBe([]);
});

it('forgets the forms named for one question before the next', function (): void {
    $hosting = aMachineKeeping(theGuardNeverInstalled());
    $screen = theScreenKeeping($hosting);
    $screen->wouldInstall('watch');
    $screen->choose('library');
    $screen->neverMind();
    $screen->wouldInstall('watch');

    expect($screen->naming)->toBe([])
        ->and($screen->hasEveryChoice())->toBeFalse();
});
