<?php

declare(strict_types=1);

use Modules\Kernel\Api\ACleanupCandidate;
use Modules\Kernel\Api\ACleanupPlan;
use Modules\Kernel\Api\ACleanupPlanId;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AFileCleaned;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ATitleToCleanUp;
use Modules\Kernel\Api\CuratorId;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowBig;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ItsProof;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheCandidates;
use Modules\Kernel\Api\TheCleanup;
use Modules\Kernel\Api\TheEpisodesAFileHolds;
use Modules\Kernel\Api\TheFilesCleaned;
use Modules\Kernel\Api\TheLastApply;
use Modules\Kernel\Api\TheLastPlanning;
use Modules\Kernel\Api\TheTitlesToCleanUp;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatRemovingAFileCameTo;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereAnEpisodeFalls;
use Modules\Kernel\Api\WhereCleanupStands;
use Modules\Kernel\Api\Whose;
use Modules\Kernel\Api\WhyACandidateWasChosen;
use Modules\Operator\Internal\Screens\WhatCleanupWouldRemove;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeRouter;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatCleansUp;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

/** When the screen is drawn, in these tests. */
const WHEN_CLEANUP_IS_READ = 1_795_563_600;

/** The id the plan these tests draw is under. */
const THE_PLAN_DRAWN = 'a3f1c2d4e5b60718293a4b5c6d7e8f90a1b2c3d4e5f60718293a4b5c6d7e8f9';

/** The id of a plan the stack drew again once the library changed. */
const THE_PLAN_DRAWN_AGAIN = 'b4e2d3c5f6a71829304b5c6d7e8f9a01b2c3d4e5f60718293a4b5c6d7e8f9a0';

function theCleanupStack(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
}

/**
 * @param array<string, string> $with
 */
function aCleanupLine(string $key, array $with = []): string
{
    return Catalogue::words()->for($key, $with);
}

/** A plan under `$id` holding a film of one file and a series of two episodes' files. */
function aCleanupPlan(string $id = THE_PLAN_DRAWN): ACleanupPlan
{
    $played = Instant::atEpochSeconds(WHEN_CLEANUP_IS_READ - (200 * 86_400));

    return ACleanupPlan::drawn(ACleanupPlanId::drawnAs($id), Instant::atEpochSeconds(WHEN_CLEANUP_IS_READ - 3_600), 9_000_000_000, TheTitlesToCleanUp::these(
        ATitleToCleanUp::of('radarr', CuratorId::given(12), KindOfTitle::Film, 'The Long Walk', TheCandidates::these(
            ACleanupCandidate::chosen(CuratorId::given(301), '/media/films/The Long Walk (2019)/The Long Walk.mkv', 5_000_000_000, TheEpisodesAFileHolds::these(), WhyACandidateWasChosen::PlayedAndIdle, $played, 2),
        )),
        ATitleToCleanUp::of('sonarr', CuratorId::given(7), KindOfTitle::Series, 'Harbour Lights', TheCandidates::these(
            ACleanupCandidate::chosen(CuratorId::given(411), '/media/series/Harbour Lights/Season 01/S01E01.mkv', 2_000_000_000, TheEpisodesAFileHolds::these(WhereAnEpisodeFalls::at(1, 1)), WhyACandidateWasChosen::PlayedAndIdle, $played, 1),
            ACleanupCandidate::chosen(CuratorId::given(412), '/media/series/Harbour Lights/Season 01/S01E02.mkv', 2_000_000_000, TheEpisodesAFileHolds::these(WhereAnEpisodeFalls::at(1, 2)), WhyACandidateWasChosen::PlayedAndIdle, $played, 0),
        )),
    ));
}

/** Cleanup as `$stands` says, proven, with `$plan` drawn and `$applied` its last apply. */
function cleanupAs(WhereCleanupStands $stands = WhereCleanupStands::AwaitingConfirmation, ?ACleanupPlan $plan = null, bool $nothingMatches = false, ?TheLastApply $applied = null, string $refused = ''): TheCleanup
{
    return TheCleanup::reported(
        $stands,
        ItsProof::of(WhatTheProofSays::Working, 'the record of playback, the request service and the curators', WhenItSays::at(Instant::atEpochSeconds(WHEN_CLEANUP_IS_READ - 7_200)), ''),
        idleDays: 180,
        planning: TheLastPlanning::cameTo($plan ?? aCleanupPlan(), $nothingMatches, $refused),
        applied: $applied ?? TheLastApply::none(),
        rehearsed: false,
    );
}

function theCleanupScreen(AStackThatCleansUp $cleaning, bool $signedIn = true): WhatCleanupWouldRemove
{
    $stack = theCleanupStack();
    $keychain = AKeychainInMemory::working();

    if ($signedIn) {
        $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    }

    $screen = new WhatCleanupWouldRemove(
        $cleaning,
        $keychain,
        FrozenClock::at(Instant::atEpochSeconds(WHEN_CLEANUP_IS_READ)),
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        AJobThatSays::nothing(),
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

/** How a size reads on the screen. */
function aCleanupSize(int $bytes): string
{
    $big = HowBig::of($bytes);

    return aCleanupLine('cleanup.candidate.size', ['figure' => (string) $big->figure, 'unit' => aCleanupLine($big->said)]);
}

it('is served at its own path', function (): void {
    expect(data_get(NativeRouter::resolve(str_replace('{stack}', theCleanupStack()->id()->stored(), AStacksScreen::Cleanup->value)), 'class'))->toBe(WhatCleanupWouldRemove::class);
});

it('shows each candidate with the rule that chose it, the room it gives back and the evidence the stack gave, naming nobody', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theCleanupScreen(AStackThatCleansUp::with(cleanupAs())))->said();
    $evidence = static fn(int $finished): string => aCleanupLine('cleanup.candidate.evidence', ['ago' => trans_choice('health.ago.days', 200), 'finished' => trans_choice('cleanup.candidate.finished', $finished)]);

    expect($said)->toContain(aCleanupLine('cleanup.state.awaiting-confirmation'))
        ->and($said)->toContain(trans_choice('cleanup.idle_days', 180))
        ->and($said)->toContain(aCleanupLine('automations.proof.working'))
        ->and($said)->toContain(aCleanupLine('cleanup.names_nobody'))
        ->and($said)->toContain(aCleanupLine('cleanup.plan.drawn', ['ago' => trans_choice('health.ago.hours', 1)]))
        ->and($said)->toContain('The Long Walk')
        ->and($said)->toContain('/media/films/The Long Walk (2019)/The Long Walk.mkv')
        ->and($said)->toContain(aCleanupSize(5_000_000_000))
        ->and($said)->toContain(aCleanupLine('cleanup.rule.played-and-idle'))
        ->and($said)->toContain($evidence(2));
});

it('shows a series as each of its files, each with its episode and its own evidence', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theCleanupScreen(AStackThatCleansUp::with(cleanupAs())))->said();

    expect($said)->toContain('Harbour Lights')
        ->and($said)->toContain(sprintf('%s · %s', aCleanupLine('cleanup.kind.tv'), 'sonarr'))
        ->and($said)->toContain('/media/series/Harbour Lights/Season 01/S01E01.mkv', '/media/series/Harbour Lights/Season 01/S01E02.mkv')
        ->and($said)->toContain(sprintf('%s · S01E01', aCleanupSize(2_000_000_000)), sprintf('%s · S01E02', aCleanupSize(2_000_000_000)))
        ->and($said)->toContain(aCleanupLine('cleanup.candidate.evidence', ['ago' => trans_choice('health.ago.days', 200), 'finished' => trans_choice('cleanup.candidate.finished', 1)]))
        ->and($said)->toContain(aCleanupLine('cleanup.candidate.evidence', ['ago' => trans_choice('health.ago.days', 200), 'finished' => trans_choice('cleanup.candidate.finished', 0)]));
});

it('says each state cleanup can be in as itself', function (WhereCleanupStands $stands): void {
    expect(WhatTheDeviceWouldDraw::by(theCleanupScreen(AStackThatCleansUp::with(cleanupAs($stands))))->said())
        ->toContain(aCleanupLine($stands === WhereCleanupStands::Something ? TheWordsForSomethingElse::SAID : sprintf('cleanup.state.%s', $stands->value)));
})->with(WhereCleanupStands::cases());

it('says a plan that matched nothing found nothing, and offers nothing to confirm', function (): void {
    $drawn = WhatTheDeviceWouldDraw::by(theCleanupScreen(AStackThatCleansUp::with(cleanupAs(WhereCleanupStands::Idle, ACleanupPlan::none(), nothingMatches: true))));

    expect($drawn->said())->toContain(aCleanupLine('cleanup.plan.nothing_matches'))
        ->and($drawn->offers())->not->toContain(aCleanupLine('cleanup.now.review'))
        ->and($drawn->offers())->toContain(aCleanupLine('cleanup.now.plan'));
});

it('says where no plan is drawn', function (): void {
    expect(WhatTheDeviceWouldDraw::by(theCleanupScreen(AStackThatCleansUp::with(cleanupAs(WhereCleanupStands::Idle, ACleanupPlan::none()))))->said())
        ->toContain(aCleanupLine('cleanup.plan.none'));
});

it('removes nothing until the plan shown is confirmed, then sends that plan and no other', function (): void {
    $cleaning = AStackThatCleansUp::with(cleanupAs());
    $screen = theCleanupScreen($cleaning);
    $screen->apply();

    expect($cleaning->asked())->toBe([]);

    $screen->confirm();
    $confirming = WhatTheDeviceWouldDraw::by($screen);

    expect($confirming->said())->toContain(trans_choice('cleanup.confirm.removes', 3, ['figure' => HowBig::of(9_000_000_000)->figure, 'unit' => aCleanupLine(HowBig::of(9_000_000_000)->said)]))
        ->and($confirming->said())->toContain(aCleanupLine('cleanup.confirm.only_this_plan'), aCleanupLine('cleanup.confirm.what_stays'))
        ->and($confirming->offers())->toContain(aCleanupLine('cleanup.confirm.remove'), aCleanupLine('cleanup.confirm.keep'));

    $screen->apply();

    expect($cleaning->asked())->toBe(['cleanup', sprintf('apply %s', THE_PLAN_DRAWN)]);
});

it('lets a confirmation go once it is used, so a later run is confirmed again', function (): void {
    $cleaning = AStackThatCleansUp::with(cleanupAs())->working(WhatBecameOfTheWork::answered(cleanupAs()), WhatBecameOfTheWork::noOutcome());
    $screen = theCleanupScreen($cleaning);
    $screen->confirm();
    $screen->apply();
    $screen->apply();

    expect($cleaning->asked())->toBe(['cleanup', sprintf('apply %s', THE_PLAN_DRAWN)])
        ->and($screen->isConfirming())->toBeFalse();
});

it('has a plan the stack re-presents confirmed afresh, sending nothing on the confirmation given before', function (): void {
    $cleaning = AStackThatCleansUp::with(cleanupAs());
    $screen = theCleanupScreen($cleaning);
    $screen->confirm();
    $cleaning->nowAnswers(cleanupAs(plan: aCleanupPlan(THE_PLAN_DRAWN_AGAIN)));
    $screen->again();

    expect($screen->isConfirming())->toBeFalse()
        ->and(WhatTheDeviceWouldDraw::by($screen)->offers())->not->toContain(aCleanupLine('cleanup.confirm.remove'));

    $screen->apply();

    expect($cleaning->asked())->toBe(['cleanup', 'cleanup']);

    $screen->confirm();
    $screen->apply();

    expect($cleaning->asked())->toBe(['cleanup', 'cleanup', sprintf('apply %s', THE_PLAN_DRAWN_AGAIN)]);
});

it('leaves the plan unconfirmed when the operator keeps the files', function (): void {
    $cleaning = AStackThatCleansUp::with(cleanupAs());
    $screen = theCleanupScreen($cleaning);
    $screen->confirm();
    $screen->keep();
    $screen->apply();

    expect($cleaning->asked())->toBe(['cleanup'])
        ->and(WhatTheDeviceWouldDraw::by($screen)->offers())->toContain(aCleanupLine('cleanup.now.review'));
});

it('offers no confirmation while cleanup is held, and says so', function (): void {
    $cleaning = AStackThatCleansUp::with(cleanupAs(WhereCleanupStands::Held));
    $screen = theCleanupScreen($cleaning);
    $screen->confirm();
    $screen->apply();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($cleaning->asked())->toBe(['cleanup'])
        ->and($drawn->said())->toContain(aCleanupLine('cleanup.now.held'))
        ->and($drawn->offers())->not->toContain(aCleanupLine('cleanup.now.review'));
});

it('offers no confirmation of a plan holding a title of a kind this app has no word for, says so, and removes nothing', function (): void {
    $played = Instant::atEpochSeconds(WHEN_CLEANUP_IS_READ - (200 * 86_400));
    $plan = ACleanupPlan::drawn(ACleanupPlanId::drawnAs(THE_PLAN_DRAWN), Instant::atEpochSeconds(WHEN_CLEANUP_IS_READ - 3_600), 5_000_000_000, TheTitlesToCleanUp::these(
        ATitleToCleanUp::of('radarr', CuratorId::given(12), KindOfTitle::Something, 'The Long Walk', TheCandidates::these(
            ACleanupCandidate::chosen(CuratorId::given(301), '/media/films/The Long Walk.mkv', 5_000_000_000, TheEpisodesAFileHolds::these(), WhyACandidateWasChosen::Something, $played, 2),
        )),
    ));
    $cleaning = AStackThatCleansUp::with(cleanupAs(plan: $plan));
    $screen = theCleanupScreen($cleaning);
    $screen->confirm();
    $screen->apply();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($cleaning->asked())->toBe(['cleanup'])
        ->and($screen->isConfirming())->toBeFalse()
        ->and($drawn->said())->toContain('The Long Walk', sprintf('%s · %s', aCleanupLine(TheWordsForSomethingElse::SAID), 'radarr'), aCleanupLine(TheWordsForSomethingElse::NOT_OFFERED))
        ->and($drawn->offers())->not->toContain(aCleanupLine('cleanup.now.review'))
        ->and($drawn->offers())->not->toContain(aCleanupLine('cleanup.confirm.remove'));
});

it('says an outcome of the last apply this app has no word for as such, beside the others', function (): void {
    $applied = TheLastApply::at(Instant::atEpochSeconds(WHEN_CLEANUP_IS_READ - 86_400), ACleanupPlanId::drawnAs(THE_PLAN_DRAWN), TheFilesCleaned::these(
        AFileCleaned::of('radarr', 'The Long Walk', '/media/films/The Long Walk.mkv', WhatRemovingAFileCameTo::Something, ''),
        AFileCleaned::of('sonarr', 'Harbour Lights', '/media/series/Harbour Lights/S01E01.mkv', WhatRemovingAFileCameTo::Removed, ''),
    ));
    $said = WhatTheDeviceWouldDraw::by(theCleanupScreen(AStackThatCleansUp::with(cleanupAs(WhereCleanupStands::Idle, ACleanupPlan::none(), applied: $applied))))->said();

    expect($said)->toContain(sprintf('%s · %s', '/media/films/The Long Walk.mkv', aCleanupLine(TheWordsForSomethingElse::SAID)))
        ->and($said)->toContain(sprintf('%s · %s', '/media/series/Harbour Lights/S01E01.mkv', aCleanupLine('cleanup.came_to.removed')));
});

it('shows what the last apply came to, a file gone by other means as already gone and a kept one with why', function (): void {
    $applied = TheLastApply::at(Instant::atEpochSeconds(WHEN_CLEANUP_IS_READ - 86_400), ACleanupPlanId::drawnAs(THE_PLAN_DRAWN), TheFilesCleaned::these(
        AFileCleaned::of('radarr', 'The Long Walk', '/media/films/The Long Walk.mkv', WhatRemovingAFileCameTo::Removed, ''),
        AFileCleaned::of('sonarr', 'Harbour Lights', '/media/series/Harbour Lights/S01E01.mkv', WhatRemovingAFileCameTo::AlreadyGone, ''),
        AFileCleaned::of('sonarr', 'Harbour Lights', '/media/series/Harbour Lights/S01E02.mkv', WhatRemovingAFileCameTo::Kept, 'sonarr did not answer'),
    ));
    $said = WhatTheDeviceWouldDraw::by(theCleanupScreen(AStackThatCleansUp::with(cleanupAs(WhereCleanupStands::Idle, ACleanupPlan::none(), applied: $applied))))->said();

    expect($said)->toContain(aCleanupLine('cleanup.applied.when', ['ago' => trans_choice('health.ago.days', 1)]))
        ->and($said)->toContain(sprintf('%s · %s', '/media/films/The Long Walk.mkv', aCleanupLine('cleanup.came_to.removed')))
        ->and($said)->toContain(sprintf('%s · %s', '/media/series/Harbour Lights/S01E01.mkv', aCleanupLine('cleanup.came_to.already-gone')))
        ->and($said)->toContain(sprintf('%s · %s', '/media/series/Harbour Lights/S01E02.mkv', aCleanupLine('cleanup.came_to.kept')))
        ->and($said)->toContain(aCleanupLine('cleanup.applied.why', ['why' => 'sonarr did not answer']));
});

it('says why the last plan asked for was refused, in the stack\'s words', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theCleanupScreen(AStackThatCleansUp::with(cleanupAs(WhereCleanupStands::Idle, ACleanupPlan::none(), refused: 'members\' viewing history is off'))))->said();

    expect($said)->toContain(aCleanupLine('cleanup.refused'))
        ->and($said)->toContain('members\' viewing history is off');
});

it('draws an apply the stack refused in its own words, and leaves the plan to be confirmed again', function (): void {
    $cleaning = AStackThatCleansUp::with(cleanupAs())->working(WhatBecameOfTheWork::refused(ARefusalInItsWords::said('the library changed since this plan was drawn', 'Draw the plan again and confirm it.', WhatTheRefusalNamed::nothing())), WhatBecameOfTheWork::noOutcome());
    $screen = theCleanupScreen($cleaning);
    $screen->confirm();
    $screen->apply();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(aCleanupLine('cleanup.now.refused'))
        ->and($said)->toContain('the library changed since this plan was drawn')
        ->and($screen->isConfirming())->toBeFalse();
});

it('draws a plan and runs the proof, each saying first that it removes nothing, and sends nothing more while one runs', function (): void {
    $cleaning = AStackThatCleansUp::with(cleanupAs(WhereCleanupStands::Idle, ACleanupPlan::none()))->working(WhatBecameOfTheWork::underway(Job::named(AStackThatCleansUp::THE_WORK)), WhatBecameOfTheWork::answered(cleanupAs()));
    $screen = theCleanupScreen($cleaning);
    $before = WhatTheDeviceWouldDraw::by($screen);

    expect($before->said())->toContain(aCleanupLine('cleanup.now.a_plan_removes_nothing'), aCleanupLine('cleanup.now.the_proof_reads_the_sources'))
        ->and($before->offers())->toContain(aCleanupLine('cleanup.now.plan'), aCleanupLine('cleanup.now.prove'));

    $screen->drawAPlan();
    $screen->prove();
    $running = WhatTheDeviceWouldDraw::by($screen);

    expect($screen->awaitsAnOutcome())->toBeTrue()
        ->and($running->said())->toContain(aCleanupLine('cleanup.now.running'))
        ->and($running->offers())->not->toContain(aCleanupLine('cleanup.now.prove'));

    $screen->whileItRuns();

    expect($cleaning->asked())->toBe(['cleanup', 'plan', sprintf('followed %s', AStackThatCleansUp::THE_WORK)])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain('The Long Walk');
});

it('says where the stack no longer says what came of a proof', function (): void {
    $screen = theCleanupScreen(AStackThatCleansUp::with(cleanupAs())->working(WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome()));
    $screen->prove();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aCleanupLine('cleanup.now.no_outcome'));
});

it('asks for a session rather than cleaning up where this device holds none', function (): void {
    $cleaning = AStackThatCleansUp::with(cleanupAs());
    $screen = theCleanupScreen($cleaning, signedIn: false);
    $screen->drawAPlan();

    expect($screen->answer()->went->isSignedIn)->toBeFalse()
        ->and($cleaning->asked())->toBe([]);
});

it('says what stood in the way where the stack could not be asked', function (): void {
    $screen = theCleanupScreen(AStackThatCleansUp::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)));

    expect($screen->answer()->went->cameBack())->toBeFalse()
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aCleanupLine(KindOfObstacle::StackDidNotAnswer->said()));
});

it('asks once a frame, and again when asked again', function (): void {
    $cleaning = AStackThatCleansUp::with(cleanupAs());
    $screen = theCleanupScreen($cleaning);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->answer();

    expect($cleaning->asked())->toBe(['cleanup']);

    $screen->again();
    WhatTheDeviceWouldDraw::by($screen);

    expect($cleaning->asked())->toBe(['cleanup', 'cleanup']);
});
