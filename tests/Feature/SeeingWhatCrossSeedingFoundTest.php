<?php

declare(strict_types=1);

use Modules\Kernel\Api\ACrossSeedMatch;
use Modules\Kernel\Api\ACrossSeedPass;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AMatchedItem;
use Modules\Kernel\Api\ANamedCredential;
use Modules\Kernel\Api\AnIndexerAsked;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ASearchAsked;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowACredentialStands;
use Modules\Kernel\Api\HowALinkFormed;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\ItsProof;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheCrossSeeding;
use Modules\Kernel\Api\TheLastPass;
use Modules\Kernel\Api\TheMatchedItems;
use Modules\Kernel\Api\TheNamedCredentials;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhatTheProofSays;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhereCrossSeedingStands;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Screens\WhatCrossSeedingFound;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeRouter;
use Tests\Support\AroundThePhone;
use Tests\Support\Catalogue;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatCrossSeeds;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

/** When the screen is drawn, in these tests. */
const WHEN_CROSS_SEEDING_IS_READ = 1_795_563_600;

function theCrossSeedingStack(): Stack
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
function aCrossSeedingLine(string $key, array $with = []): string
{
    return Catalogue::words()->for($key, $with);
}

/** Cross-seeding not yet proven, its client as `$client` says, with an ended pass and a match of each decision but would-add. */
function crossSeedingThatFound(?HowACredentialStands $client = null, WhereCrossSeedingStands $stands = WhereCrossSeedingStands::Unproven): TheCrossSeeding
{
    return TheCrossSeeding::reported(
        $stands,
        'cross-seed',
        ItsProof::of(WhatTheProofSays::Unproven, 'a held item', WhenItSays::unsaid(), 'no test search has matched yet'),
        $client ?? HowACredentialStands::taken(),
        TheNamedCredentials::these(ANamedCredential::of('ipt', HowACredentialStands::taken()), ANamedCredential::of('tl', HowACredentialStands::refused('the key expired'))),
        TheLastPass::ran(ACrossSeedPass::adding(
            Instant::atEpochSeconds(WHEN_CROSS_SEEDING_IS_READ - 7_200),
            WhenItSays::at(Instant::atEpochSeconds(WHEN_CROSS_SEEDING_IS_READ - 3_600)),
            AnIndexerAsked::answered('ipt'),
            AnIndexerAsked::failed('tl', 'it timed out'),
        )),
        TheMatchedItems::these(
            AMatchedItem::of('Sintel (2010)', ACrossSeedMatch::added('ipt', '/data/cross/Sintel', HowALinkFormed::Hardlink)),
            AMatchedItem::of(
                'Tears of Steel (2012)',
                ACrossSeedMatch::added('ipt', '/data/cross/Tears', HowALinkFormed::Symlink),
                ACrossSeedMatch::nearMiss('tl', 'an extra sample file'),
                ACrossSeedMatch::partial('tl', 'Featurettes/a.mkv', 'Featurettes/b.mkv'),
                ACrossSeedMatch::skipped('ipt', 'already seeded'),
                ACrossSeedMatch::refused('tl', '/data/media/Tears', '/other/cross/Tears'),
            ),
        ),
    );
}

/**
 * A match as its group lists it: on its tracker, with its detail.
 *
 * @param array<string, string> $with
 */
function aMatchLine(string $tracker, string $key, array $with): string
{
    return aCrossSeedingLine('cross_seeding.match.on', ['tracker' => $tracker, 'detail' => aCrossSeedingLine($key, $with)]);
}

function crossSeedingThatFoundNothing(): TheCrossSeeding
{
    return TheCrossSeeding::reported(
        WhereCrossSeedingStands::Ready,
        'cross-seed',
        ItsProof::of(WhatTheProofSays::Working, 'a held item', WhenItSays::unsaid(), ''),
        HowACredentialStands::taken(),
        TheNamedCredentials::these(),
        TheLastPass::none(),
        TheMatchedItems::these(),
    );
}

function theCrossSeedingScreen(AStackThatCrossSeeds $seeding, bool $signedIn = true): WhatCrossSeedingFound
{
    $stack = theCrossSeedingStack();
    $keychain = AKeychainInMemory::working();

    if ($signedIn) {
        $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    }

    $screen = new WhatCrossSeedingFound(
        $seeding,
        $keychain,
        FrozenClock::at(Instant::atEpochSeconds(WHEN_CROSS_SEEDING_IS_READ)),
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        AJobThatSays::nothing(),
    );
    $screen->setParams(['stack' => $stack->id()->stored()]);

    return $screen;
}

it('is served at its own path', function (): void {
    expect(data_get(NativeRouter::resolve(str_replace('{stack}', theCrossSeedingStack()->id()->stored(), AStacksScreen::CrossSeed->value)), 'class'))->toBe(WhatCrossSeedingFound::class);
});

it('shows the tool, its state and proof, how each indexer credential stands and the last pass, never an unproven tool as working', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theCrossSeedingScreen(AStackThatCrossSeeds::with(crossSeedingThatFound())))->said();

    expect($said)->toContain(aCrossSeedingLine('cross_seeding.state.unproven'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.tool', ['tool' => 'cross-seed']))
        ->and($said)->toContain(aCrossSeedingLine('automations.proof.unproven'))
        ->and($said)->toContain('no test search has matched yet')
        ->and($said)->not->toContain(aCrossSeedingLine('automations.proof.working'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.client.taken'))
        ->and($said)->toContain('ipt')
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.credential.taken'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.credential.refused', ['name' => 'tl']))
        ->and($said)->toContain('the key expired')
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.pass.adding'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.pass.started', ['ago' => trans_choice('health.ago.hours', 2)]))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.pass.ended', ['ago' => trans_choice('health.ago.hours', 1)]))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.pass.indexer_answered'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.pass.indexer_failed', ['indexer' => 'tl']))
        ->and($said)->toContain('it timed out');
});

it('groups each match under its decision, counting the added, listing item, tracker and detail, and draws no group nothing came to', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theCrossSeedingScreen(AStackThatCrossSeeds::with(crossSeedingThatFound())))->said();

    expect($said)->toContain(aCrossSeedingLine('cross_seeding.decision.added', ['count' => '2']))
        ->and($said)->toContain('Sintel (2010)')
        ->and($said)->toContain(aMatchLine('ipt', 'cross_seeding.link.hardlink', ['link' => '/data/cross/Sintel']))
        ->and($said)->toContain(aMatchLine('ipt', 'cross_seeding.link.symlink', ['link' => '/data/cross/Tears']))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.decision.near-miss'))
        ->and($said)->toContain(aMatchLine('tl', 'cross_seeding.match.near-miss', ['difference' => 'an extra sample file']))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.decision.partial'))
        ->and($said)->toContain(aMatchLine('tl', 'cross_seeding.match.partial', ['missing' => 'Featurettes/a.mkv, Featurettes/b.mkv']))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.decision.skipped'))
        ->and($said)->toContain(aMatchLine('ipt', 'cross_seeding.match.skipped', ['why' => 'already seeded']))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.decision.refused'))
        ->and($said)->toContain(aMatchLine('tl', 'cross_seeding.match.refused', ['source' => '/data/media/Tears', 'link' => '/other/cross/Tears']))
        ->and($said)->not->toContain(aCrossSeedingLine('cross_seeding.decision.would-add'))
        ->and($said)->not->toContain(aCrossSeedingLine('cross_seeding.match.none'));
});

it('says each state the tool can be in as itself', function (WhereCrossSeedingStands $stands): void {
    expect(WhatTheDeviceWouldDraw::by(theCrossSeedingScreen(AStackThatCrossSeeds::with(crossSeedingThatFound(stands: $stands))))->said())
        ->toContain(aCrossSeedingLine($stands->saidOnTheScreen()));
})->with(WhereCrossSeedingStands::cases());

it('says so where no pass has run, nothing matched and the tool names no indexer', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theCrossSeedingScreen(AStackThatCrossSeeds::with(crossSeedingThatFoundNothing())))->said();

    expect($said)->toContain(aCrossSeedingLine('cross_seeding.pass.none'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.match.none'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.no_indexers'));
});

it('offers looking, searching and adding, and the proof, while the client takes the credential', function (): void {
    $offers = WhatTheDeviceWouldDraw::by(theCrossSeedingScreen(AStackThatCrossSeeds::with(crossSeedingThatFound())))->offers();

    expect($offers)->toContain(aCrossSeedingLine('cross_seeding.now.look'))
        ->and($offers)->toContain(aCrossSeedingLine('cross_seeding.now.add'))
        ->and($offers)->toContain(aCrossSeedingLine('cross_seeding.now.prove'));
});

it('says additions are halted and why the client refused, offers no search that adds, and still offers looking', function (): void {
    $seeding = AStackThatCrossSeeds::with(crossSeedingThatFound(HowACredentialStands::refused('the client refused the key')));
    $screen = theCrossSeedingScreen($seeding);
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->searchAndSeed();

    expect($drawn->said())->toContain(aCrossSeedingLine('cross_seeding.client.halted'))
        ->and($drawn->said())->toContain('the client refused the key')
        ->and($drawn->offers())->not->toContain(aCrossSeedingLine('cross_seeding.now.add'))
        ->and($drawn->said())->not->toContain(aCrossSeedingLine('cross_seeding.now.adding_reuses_the_files'))
        ->and($drawn->offers())->toContain(aCrossSeedingLine('cross_seeding.now.look'))
        ->and($seeding->asked())->toBe(['cross-seeding']);
});

it('says a client credential in a word this app has no word for, withholds the search that adds and sends none, and still offers looking', function (): void {
    $seeding = AStackThatCrossSeeds::with(crossSeedingThatFound(HowACredentialStands::something(), WhereCrossSeedingStands::Something));
    $screen = theCrossSeedingScreen($seeding);
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->searchAndSeed();

    expect($drawn->said())->toContain(__('words.something_else'), __('words.update_to_do_it'), 'the key expired', 'Sintel (2010)')
        ->and($drawn->said())->not->toContain(aCrossSeedingLine('cross_seeding.client.halted'))
        ->and($drawn->said())->not->toContain(aCrossSeedingLine('cross_seeding.client.taken'))
        ->and($drawn->offers())->not->toContain(aCrossSeedingLine('cross_seeding.now.add'))
        ->and($drawn->offers())->toContain(aCrossSeedingLine('cross_seeding.now.look'))
        ->and($seeding->asked())->toBe(['cross-seeding']);
});

it('draws a match, a link, an indexer and a search the stack names in words this app has no word for, beside the rest', function (): void {
    $seeding = AStackThatCrossSeeds::with(TheCrossSeeding::reported(
        WhereCrossSeedingStands::Ready,
        'cross-seed',
        ItsProof::of(WhatTheProofSays::Working, 'a held item', WhenItSays::unsaid(), ''),
        HowACredentialStands::taken(),
        TheNamedCredentials::these(ANamedCredential::of('ipt', HowACredentialStands::something())),
        TheLastPass::ran(ACrossSeedPass::adding(Instant::atEpochSeconds(WHEN_CROSS_SEEDING_IS_READ - 7_200), WhenItSays::unsaid(), AnIndexerAsked::inSomethingElse('tl'))),
        TheMatchedItems::these(AMatchedItem::of('Sintel (2010)', ACrossSeedMatch::something('ipt'), ACrossSeedMatch::added('tl', '/data/cross/Sintel', HowALinkFormed::Something))),
    )->asked(ASearchAsked::something(), rehearsed: false));
    $said = WhatTheDeviceWouldDraw::by(theCrossSeedingScreen($seeding))->said();

    expect($said)->toContain(__('words.something_else'), 'Sintel (2010)', 'ipt', 'tl', aMatchLine('ipt', 'words.something_else', []), aMatchLine('tl', 'words.something_else', []))
        ->and($said)->not->toContain('cross_seeding.');
});

it('says before any pass that the stack gives no bound for it, that adding reuses the files on disk, and that the proof is one search', function (): void {
    $said = WhatTheDeviceWouldDraw::by(theCrossSeedingScreen(AStackThatCrossSeeds::with(crossSeedingThatFound())))->said();

    expect($said)->toContain(aCrossSeedingLine('cross_seeding.now.searching_has_no_bound'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.now.adding_reuses_the_files'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.now.the_proof_is_one_search'));
});

it('looks only, and shows the dry run the stack answered at once with what a pass that adds would add', function (): void {
    $looked = TheCrossSeeding::reported(
        WhereCrossSeedingStands::Searching,
        'cross-seed',
        ItsProof::of(WhatTheProofSays::Working, 'a held item', WhenItSays::unsaid(), ''),
        HowACredentialStands::taken(),
        TheNamedCredentials::these(),
        TheLastPass::ran(ACrossSeedPass::dryRun(Instant::atEpochSeconds(WHEN_CROSS_SEEDING_IS_READ), WhenItSays::unsaid())),
        TheMatchedItems::these(AMatchedItem::of('Sintel (2010)', ACrossSeedMatch::wouldAdd('tl'))),
    )->asked(ASearchAsked::started(), rehearsed: true);
    $seeding = AStackThatCrossSeeds::with(crossSeedingThatFound())->working(WhatBecameOfTheWork::answered($looked), WhatBecameOfTheWork::noOutcome());
    $screen = theCrossSeedingScreen($seeding);
    $screen->look();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($seeding->asked())->toBe(['look'])
        ->and($screen->awaitsAnOutcome())->toBeFalse()
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.searched.started'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.pass.dry_run'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.pass.running'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.decision.would-add'))
        ->and($said)->toContain(aCrossSeedingLine('cross_seeding.match.on', ['tracker' => 'tl', 'detail' => aCrossSeedingLine('cross_seeding.match.would-add')]));
});

it('searches and adds, and says a pass was already running where the tool was busy', function (): void {
    $busy = crossSeedingThatFound()->asked(ASearchAsked::busy(), rehearsed: false);
    $seeding = AStackThatCrossSeeds::with(crossSeedingThatFound())->working(WhatBecameOfTheWork::answered($busy), WhatBecameOfTheWork::noOutcome());
    $screen = theCrossSeedingScreen($seeding);
    $screen->searchAndSeed();

    expect($seeding->asked())->toBe(['cross-seeding', 'search and add'])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aCrossSeedingLine('cross_seeding.searched.busy'));
});

it('says the tool did not start a pass, and why', function (): void {
    $unanswered = crossSeedingThatFound()->asked(ASearchAsked::unanswered('the tool is restarting'), rehearsed: false);
    $seeding = AStackThatCrossSeeds::with(crossSeedingThatFound())->working(WhatBecameOfTheWork::answered($unanswered), WhatBecameOfTheWork::noOutcome());
    $screen = theCrossSeedingScreen($seeding);
    $screen->searchAndSeed();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aCrossSeedingLine('cross_seeding.searched.unanswered'))
        ->toContain('the tool is restarting');
});

it('runs the proof, sends nothing more while it runs, and shows cross-seeding as the proof left it', function (): void {
    $proved = crossSeedingThatFound(stands: WhereCrossSeedingStands::Ready);
    $seeding = AStackThatCrossSeeds::with(crossSeedingThatFound())->working(WhatBecameOfTheWork::underway(Job::named(AStackThatCrossSeeds::THE_WORK)), WhatBecameOfTheWork::answered($proved));
    $screen = theCrossSeedingScreen($seeding);
    $screen->prove();
    $screen->look();
    $running = WhatTheDeviceWouldDraw::by($screen);

    expect($screen->awaitsAnOutcome())->toBeTrue()
        ->and($running->said())->toContain(aCrossSeedingLine('cross_seeding.now.running'))
        ->and($running->offers())->not->toContain(aCrossSeedingLine('cross_seeding.now.look'));

    $screen->whileItRuns();

    expect($seeding->asked())->toBe(['prove', 'cross-seeding', sprintf('followed %s', AStackThatCrossSeeds::THE_WORK)])
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aCrossSeedingLine('cross_seeding.state.ready'));
});

it('draws a refused search in the stack\'s own words, and says where the stack no longer says what came of the proof', function (): void {
    $refused = theCrossSeedingScreen(AStackThatCrossSeeds::with(crossSeedingThatFound())->working(WhatBecameOfTheWork::refused(ARefusalInItsWords::said('additions are halted', 'The client refuses the key.', WhatTheRefusalNamed::nothing())), WhatBecameOfTheWork::noOutcome()));
    $refused->searchAndSeed();
    $said = WhatTheDeviceWouldDraw::by($refused)->said();

    expect($said)->toContain(aCrossSeedingLine('cross_seeding.now.refused'))
        ->and($said)->toContain('additions are halted');

    $ended = theCrossSeedingScreen(AStackThatCrossSeeds::with(crossSeedingThatFound())->working(WhatBecameOfTheWork::noOutcome(), WhatBecameOfTheWork::noOutcome()));
    $ended->prove();

    expect(WhatTheDeviceWouldDraw::by($ended)->said())->toContain(aCrossSeedingLine('cross_seeding.now.no_outcome'));
});

it('says what stood in the way of a search the stack could not be asked for, offering to ask again once', function (): void {
    $screen = theCrossSeedingScreen(AStackThatCrossSeeds::with(crossSeedingThatFound())->working(WhatBecameOfTheWork::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)), WhatBecameOfTheWork::noOutcome()));
    $screen->look();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(aCrossSeedingLine(KindOfObstacle::StackDidNotAnswer->said()))
        ->and(array_count_values($drawn->offers())[aCrossSeedingLine('health.ask_again')])->toBe(1);
});

it('asks for a session rather than cross-seeding where this device holds none', function (): void {
    $seeding = AStackThatCrossSeeds::with(crossSeedingThatFound());
    $screen = theCrossSeedingScreen($seeding, signedIn: false);
    $screen->look();

    expect($screen->answer()->went->isSignedIn)->toBeFalse()
        ->and($seeding->asked())->toBe([]);
});

it('says what stood in the way where the stack could not be asked', function (): void {
    $screen = theCrossSeedingScreen(AStackThatCrossSeeds::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)));

    expect($screen->answer()->went->cameBack())->toBeFalse()
        ->and(WhatTheDeviceWouldDraw::by($screen)->said())->toContain(aCrossSeedingLine(KindOfObstacle::StackDidNotAnswer->said()));
});

it('asks once a frame, and again when asked again', function (): void {
    $seeding = AStackThatCrossSeeds::with(crossSeedingThatFound());
    $screen = theCrossSeedingScreen($seeding);
    WhatTheDeviceWouldDraw::by($screen);
    $screen->answer();

    expect($seeding->asked())->toBe(['cross-seeding']);

    $screen->again();
    WhatTheDeviceWouldDraw::by($screen);

    expect($seeding->asked())->toBe(['cross-seeding', 'cross-seeding']);
});
