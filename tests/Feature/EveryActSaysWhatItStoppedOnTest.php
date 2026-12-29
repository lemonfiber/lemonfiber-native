<?php

declare(strict_types=1);

use Modules\Dx\Api\AStandInStack;
use Modules\Dx\Internal\WhatTheWireWouldAnswer;
use Modules\Dx\Providers\DxServiceProvider;
use Modules\Kernel\Api\ACopyAsked;
use Modules\Kernel\Api\AGuardAskedFor;
use Modules\Kernel\Api\Form;
use Modules\Kernel\Api\Forms;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Operator\Internal\CredentialsFollowed;
use Modules\Operator\Internal\TheOnlyJob;
use Modules\Sdk\Api\Clients;
use Modules\Sdk\Api\PinnedClients;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeComponent;
use Saloon\Exceptions\NoMockResponseFoundException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\PendingRequest;
use Tests\Support\AProblemSent;
use Tests\Support\ScreensThatSendActs;
use Tests\Support\Tree;
use Tests\Support\WhatTheDeviceWouldDraw;

// An act the stack stopped on a problem is said in the stack's own words, on every screen that sends one.
//
// Every operator's screen the router serves is asked itself what it follows a
// job for. Each such job is answered with a problem and the screen is drawn:
// the sentence, what it means and both ways out have to be on it, and not that
// the stack did not answer. A screen that draws the act beside a row the
// stand-in does not serve is held by the test named for it below, and a screen
// that sends an act without following one is held the same way. A new act, or a
// new screen that sends one, fails here until it is one of the three.

afterEach(function (): void {
    MockClient::destroyGlobal();
});

const WHAT_IT_STOPPED_ON = 'A folder was left behind at the mount point';

/** What only the path of a job followed holds. */
const WHERE_A_JOB_IS_FOLLOWED = '/jobs/';

/** How many more frames a screen that reads one thing a frame may take before everything on it is read. */
const FRAMES_A_SCREEN_READS_ON = 3;

/**
 * The acts drawn beside a row the stand-in does not serve, by screen and by what the job is followed for, each with the test that draws it.
 *
 * @var array<string, string>
 */
const DRAWN_BESIDE_A_ROW = [
    'PlaybackSettings InTheStore' => 'SettingWhoseViewingIsKeptTest::draws the stack\\\'s own words and every way out where a change stopped on a problem',
    'CopiesRun InTheStore' => 'SettingHowCopiesRunTest::draws the stack\\\'s own words and every way out where a change stopped on a problem',
    'OwnSettings InTheStore' => 'ChangingTheStacksOwnSettingTest::draws the stack\\\'s own words and every way out where a change stopped on a problem',
    'PluginSettings InTheStore' => 'ChangingAPluginsSettingTest::draws the stack\\\'s own words and every way out where a change stopped on a problem',
    'Waiting InTheStore' => 'GivingAServiceWhatItWaitsForTest::draws the stack\\\'s own words and every way out where a change stopped on a problem',
    'Decided InTheStore' => 'SeeingWhatSetupDecidedTest::draws the stack\\\'s own words and every way out where changing what the store keeps stopped on a problem',
    'Decided InTheConfiguration' => 'SeeingWhatSetupDecidedTest::draws the stack\\\'s own words and every way out under the decision whose change stopped on a problem',
    'Settings InTheConfiguration' => 'LettingTheDownloadsFinishFirstTest::draws the stack\\\'s own words and every way out where the change waiting for the downloads stopped on a problem',
    'Plugins InTheConfiguration' => 'ChoosingFromThePluginCatalogueTest::draws the stack\\\'s own words and every way out where turning reach on stopped on a problem',
    'Doing Followed' => 'AStartsYesToItsInstallsTest::draws the stack\\\'s own words and every way out where the start stopped on a problem',
    'Credentials TheGrantChange' => 'EndingAGrantTest::draws the stack\\\'s own words and every way out where ending a grant stopped on a problem',
    'Granting TheGrantChange' => 'EndingAGrantTest::draws the stack\\\'s own words and every way out where ending a grant stopped on a problem',
];

/**
 * The acts a screen could follow and never sends, by screen and by what the job is followed for, each with why.
 *
 * @var array<string, string>
 */
const NEVER_SENT_THERE = [
    'Settings InTheStore' => 'every setting it lists is changed through the review of config-set, and none is kept in the settings store',
    'Settings TheSecret' => 'it offers no secret to enter',
    'Plugins InTheStore' => 'the one setting it opens is changed through the review of config-set',
];

/**
 * The screens that send an act the stack answers at once, following no job, each with the test that draws a problem on it.
 *
 * @var array<string, string>
 */
const ANSWERED_AT_ONCE = [
    'Automations' => 'SeeingWhatTheAutomationIsDoingTest::draws the stack\\\'s own words and every way out where a sync stopped on a problem',
    'Quality' => 'ChoosingHowGoodItShouldBeTest::draws the stack\\\'s own words and every way out where a choice stopped on a problem',
    'Requests' => 'SeeingWhatTheHouseholdAskedForTest::draws why the stack would not take a decision, and the list beside it',
    'Hosting' => 'SeeingWhatKeepsRunningTest::draws every way out of a refusal in the stack\\\'s order, each with the command it names',
];

/**
 * The screens built with something that sends an act, which only read with it, each with what they read.
 *
 * @var array<string, string>
 */
const ONLY_READS_WITH_IT = [
    'Elsewhere' => 'which services run',
    'Watcher' => 'which services run',
    'WhileNobodyWasLooking' => 'what runs unattended',
];

/** The stand-in that answers everything, but for what became of a job, which it answers with the problem. */
function withEveryJobStopping(): void
{
    config(['dx.stands_in' => true]);
    app()->register(new DxServiceProvider(app()), force: true);
    app()->bind(Clients::class, PinnedClients::class);
    $everythingElse = WhatTheWireWouldAnswer::asFarAs(AStandInStack::Answering);

    MockClient::destroyGlobal();
    MockClient::global(['*' => static function (PendingRequest $asked) use ($everythingElse): mixed {
        try {
            return str_contains($asked->getRequest()->resolveEndpoint(), WHERE_A_JOB_IS_FOLLOWED)
                ? AProblemSent::answered(WHAT_IT_STOPPED_ON, 500)
                : $everythingElse->guessNextResponse($asked);
        } catch (NoMockResponseFoundException $unanswered) {
            throw new AssertionError('The stand-in answers every path.', $unanswered->getCode(), previous: $unanswered);
        }
    }]);
}

/** Put on this screen what it holds once this act was sent from it. */
function asTheActLeftIt(NativeComponent $screen, AStacksScreen $at, UnitEnum $for): void
{
    $held = match (true) {
        $at === AStacksScreen::Guard && $for === TheOnlyJob::Followed => ['guarding' => AGuardAskedFor::of(Forms::these(Form::called('library')))],
        $at === AStacksScreen::Copy && $for === TheOnlyJob::Followed => ['taking' => ACopyAsked::ofTheWholeStack()],
        in_array($at, [AStacksScreen::PutBack, AStacksScreen::RunBack, AStacksScreen::GiveBack], strict: true) => ['agreed' => true],
        $for === CredentialsFollowed::TheReplacement => ['replacing' => true],
        default => [],
    };

    foreach ($held as $property => $value) {
        new ReflectionProperty($screen, $property)->setValue($screen, $value);
    }
}

/**
 * What the screen draws once the problem is on it, or on the last frame a screen reads something of its own.
 *
 * @return list<string>
 */
function whatIsDrawnOnceAllIsRead(NativeComponent $screen): array
{
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    foreach (range(1, FRAMES_A_SCREEN_READS_ON) as $frame) {
        if (in_array(WHAT_IT_STOPPED_ON, $said, strict: true)) {
            break;
        }

        $said = WhatTheDeviceWouldDraw::by($screen)->said();
    }

    return $said;
}

/** Whether a test named as `File::what it says` is there. */
function theTestIsThere(string $named): bool
{
    [$file, $says] = explode('::', $named, 2);

    return str_contains((string) file_get_contents(Tree::at(sprintf('tests/Feature/%s.php', $file))), sprintf("it('%s'", $says));
}

it('draws the stack\'s own words and every way out of every act a screen follows', function (AStacksScreen $at): void {
    withEveryJobStopping();
    $screen = ScreensThatSendActs::at($at);
    $followed = $screen instanceof NativeComponent ? ScreensThatSendActs::followedOn($screen) : [];
    $silent = [];

    foreach ($followed as $for) {
        $act = sprintf('%s %s', $at->name, $for->name);
        $screen = ScreensThatSendActs::at($at);

        if (! $screen instanceof NativeComponent || array_key_exists($act, DRAWN_BESIDE_A_ROW) || array_key_exists($act, NEVER_SENT_THERE)) {
            continue;
        }

        WhatTheDeviceWouldDraw::by($screen);
        asTheActLeftIt($screen, $at, $for);
        ScreensThatSendActs::followsAndWakes($screen, $for);
        $said = whatIsDrawnOnceAllIsRead($screen);
        $missing = array_diff(AProblemSent::drawnAs(WHAT_IT_STOPPED_ON), $said);

        if ($missing !== [] || in_array(__(KindOfObstacle::StackDidNotAnswer->said()), $said, strict: true)) {
            $silent[] = sprintf('%s leaves out "%s"', $act, implode('", "', $missing));
        }
    }

    expect($silent)->toBe([]);
})->with(AStacksScreen::cases());

it('holds every screen that sends an act, by the walk above or by a test of its own', function (): void {
    withEveryJobStopping();
    $unheld = [];
    $followed = [];

    foreach (AStacksScreen::cases() as $at) {
        $screen = ScreensThatSendActs::at($at);
        $jobs = $screen instanceof NativeComponent ? ScreensThatSendActs::followedOn($screen) : [];
        array_push($followed, ...array_map(static fn(UnitEnum $for): string => sprintf('%s %s', $at->name, $for->name), $jobs));

        if ($screen instanceof NativeComponent && $jobs === [] && ScreensThatSendActs::sends($screen)) {
            $unheld[] = $at->name;
        }
    }

    sort($unheld);
    $named = [...array_keys(ANSWERED_AT_ONCE), ...array_keys(ONLY_READS_WITH_IT)];
    sort($named);

    expect($unheld)->toBe($named)
        ->and(count($followed))->toBeGreaterThan(count(DRAWN_BESIDE_A_ROW) + count(NEVER_SENT_THERE))
        ->and(array_values(array_diff([...array_keys(DRAWN_BESIDE_A_ROW), ...array_keys(NEVER_SENT_THERE)], $followed)))->toBe([]);
});

it('names a test that is there for every act it does not draw itself', function (): void {
    $gone = array_values(array_filter([...DRAWN_BESIDE_A_ROW, ...ANSWERED_AT_ONCE], static fn(string $named): bool => ! theTestIsThere($named)));

    expect($gone)->toBe([]);
});
