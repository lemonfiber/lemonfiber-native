<?php

declare(strict_types=1);

namespace Tests\Feature;

use function __;
use function app;
use function expect;
use function it;

use Modules\Kernel\Api\AChangeAndWhy;
use Modules\Kernel\Api\AChangePutBack;
use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AnUpdateUndone;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\ARunPutBack;
use Modules\Kernel\Api\AServiceGoingBack;
use Modules\Kernel\Api\Change;
use Modules\Kernel\Api\ChangesAndWhy;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowFarItGoesBack;
use Modules\Kernel\Api\HowLongAgo;
use Modules\Kernel\Api\HowPuttingARunBackIsGoing;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KindOfObstacle;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheRecord;
use Modules\Kernel\Api\TheUpdatesUndone;
use Modules\Kernel\Api\WhatGoingBackDoes;
use Modules\Kernel\Api\WhatTheRefusalNamed;
use Modules\Kernel\Api\WhatWentBack;
use Modules\Kernel\Api\WhenItSays;
use Modules\Kernel\Api\WhenItWasMade;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Kernel\Api\Whose;
use Modules\Operator\Internal\Presenters\HowTheRecordReads;
use Modules\Operator\Internal\Screens\PuttingThatRunBack;

use function sprintf;
use function str_repeat;

use Tests\Support\AroundThePhone;
use Tests\Support\Fakes\AJobThatSays;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\AppsSettingsThatOpen;
use Tests\Support\Fakes\AStackThatHoldsCredentials;
use Tests\Support\Fakes\AStackThatKeepsARecord;
use Tests\Support\Fakes\AStackThatPutsRunsBack;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\StacksInMemory;
use Tests\Support\WhatTheDeviceWouldDraw;

use function trans_choice;

/** The moment these screens are read at, and the one the update was made at, two hours before. */
const AN_UPDATE_IS_UNDONE_AT = 1_790_150_000;

const THE_UPDATE_WAS_MADE_AT = 1_790_142_800;

/** Jellyfin's update, whose own data goes back with the household's accounts, and whose proxy keeps its data. */
function jellyfinsUpdateUndone(): TheUpdatesUndone
{
    return TheUpdatesUndone::these(AnUpdateUndone::of(
        APluginId::called('plugin-jellyfin'),
        '1.1.0',
        '1.0.0',
        AServiceGoingBack::to(ServiceId::called('jellyfin'), WhenItSays::at(Instant::atEpochSeconds(THE_UPDATE_WAS_MADE_AT)))->holdingTheAccounts(),
        AServiceGoingBack::to(ServiceId::called('jellyfin-proxy'), WhenItSays::unsaid())->holdingTheAccounts(),
    ));
}

/** A record holding that update as one run. */
function aRecordOfThatUpdate(): TheRecord
{
    return TheRecord::reaching('the last 100 runs', Change::made('Updated Jellyfin', 'plugin', 'jellyfin', WhenItWasMade::at(Instant::atEpochSeconds(THE_UPDATE_WAS_MADE_AT)), HowFarItGoesBack::Whole, 1)->undoing(jellyfinsUpdateUndone()));
}

/** The stack's report of that undo, rehearsed or carried out, leaving whatever a case says. */
function thatUpdateUndone(WhetherItWasRehearsed $was, AChangeAndWhy ...$left): HowPuttingARunBackIsGoing
{
    return HowPuttingARunBackIsGoing::done(ARunPutBack::reported(
        $was,
        WhatWentBack::these(AChangePutBack::against('jellyfin', WhatGoingBackDoes::Repin)),
        ChangesAndWhy::these(...$left),
        ChangesAndWhy::these(AChangeAndWhy::said('jellyfin', 'Run lemonfiber seed next.')),
    )->undoing(jellyfinsUpdateUndone()));
}

function theUndoScreen(AStackThatPutsRunsBack $puttingBack): PuttingThatRunBack
{
    $stack = Stack::of(
        StackId::of(Nonce::of(str_repeat('a', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('b', Fingerprint::CHARACTERS)),
    );
    $keychain = AKeychainInMemory::working();
    $keychain->keep($stack->id(), Session::of('a-session-not-a-secret'), Whose::theOperator());
    $screen = new PuttingThatRunBack(
        AStackThatKeepsARecord::with(aRecordOfThatUpdate()),
        $puttingBack,
        AStackThatHoldsCredentials::met(Obstacle::of(KindOfObstacle::StackDidNotAnswer)),
        $keychain,
        AroundThePhone::holding(StacksInMemory::holding($stack)),
        FrozenClock::at(Instant::atEpochSeconds(AN_UPDATE_IS_UNDONE_AT)),
        new AppsSettingsThatOpen(),
        AroundThePhone::listening(),
        AJobThatSays::nothing(),
    );
    $screen->setParams(['stack' => $stack->id()->stored(), 'about' => (string) THE_UPDATE_WAS_MADE_AT]);
    $screen->answer();

    return $screen;
}

/**
 * The lines that undo is told in, in the tense a screen owes it.
 *
 * @return list<mixed>
 */
function whatThatUndoSays(string $tense): array
{
    return [
        __(sprintf('stacks.run_back.update.%s.versions', $tense), ['plugin' => 'plugin-jellyfin', 'from' => '1.1.0', 'to' => '1.0.0']),
        __(sprintf('stacks.run_back.update.%s.data_goes_back', $tense), ['service' => 'jellyfin', 'ago' => trans_choice(HowLongAgo::Hours->saidOnTheScreen(), 2)]),
        __(sprintf('stacks.run_back.update.%s.set_aside', $tense)),
        __(sprintf('stacks.run_back.update.%s.accounts', $tense)),
        __(sprintf('stacks.run_back.update.%s.data_stays', $tense), ['service' => 'jellyfin-proxy']),
    ];
}

it('says what becomes of each service\'s data before anything is asked, and offers the rehearsal rather than the yes', function (): void {
    $puttingBack = AStackThatPutsRunsBack::saying(HowPuttingARunBackIsGoing::stillRunning());
    $screen = theUndoScreen($puttingBack);
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(...whatThatUndoSays('would'))
        ->and($drawn->offers())->toContain(__('stacks.run_back.rehearse'))
        ->and($drawn->offers())->not->toContain(__('stacks.run_back.put_it_back'));

    $screen->agree();

    expect($puttingBack->agreed())->toBe([])
        ->and($screen->wasAgreedTo())->toBeFalse();
});

it('rehearses first, says it is one, and puts it back only on the yes after it', function (): void {
    $puttingBack = AStackThatPutsRunsBack::sayingInTurn(thatUpdateUndone(WhetherItWasRehearsed::Rehearsed), thatUpdateUndone(WhetherItWasRehearsed::CarriedOut));
    $screen = theUndoScreen($puttingBack);
    $screen->rehearse();
    $asking = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->whileItRuns();
    $rehearsed = WhatTheDeviceWouldDraw::by($screen);

    expect($asking)->toContain(__('stacks.run_back.rehearsing'))
        ->and($asking)->not->toContain(__('stacks.run_back.putting_back'))
        ->and($rehearsed->said())->toContain(__('stacks.a_rehearsal'), __('stacks.run_back.a_rehearsal_said'), ...whatThatUndoSays('would'))
        ->and($rehearsed->offers())->toContain(__('stacks.run_back.put_it_back'))
        ->and($puttingBack->rehearsed())->toHaveCount(1)
        ->and($puttingBack->agreed())->toBe([]);

    $screen->agree();
    $putting = WhatTheDeviceWouldDraw::by($screen)->said();
    $screen->whileItRuns();
    $undone = WhatTheDeviceWouldDraw::by($screen);

    expect($puttingBack->agreed())->toHaveCount(1)
        ->and($putting)->toContain(__('stacks.run_back.putting_back'))
        ->and($undone->said())->toContain('Run lemonfiber seed next.', ...whatThatUndoSays('did'))
        ->and($undone->said())->not->toContain(__('stacks.a_rehearsal'))
        ->and($undone->offers())->not->toContain(__('stacks.run_back.put_it_back'));
});

it('offers no yes after a rehearsal that cannot promise all of it, and sends none when asked anyway', function (): void {
    $puttingBack = AStackThatPutsRunsBack::saying(thatUpdateUndone(WhetherItWasRehearsed::Rehearsed, AChangeAndWhy::said('jellyfin', 'its image is gone')));
    $screen = theUndoScreen($puttingBack);
    $screen->rehearse();
    $screen->whileItRuns();
    $screen->agree();

    expect(WhatTheDeviceWouldDraw::by($screen)->offers())->not->toContain(__('stacks.run_back.put_it_back'))
        ->and($puttingBack->agreed())->toBe([]);
});

it('says why an undo was turned back or left a service stopped, in the stack\'s words, and never that it went back', function (): void {
    $refused = HowPuttingARunBackIsGoing::refused(ARefusalInItsWords::said(
        'The household cannot come in',
        'jellyfin stays stopped',
        WhatTheRefusalNamed::as('Sam could not be removed again; the proxy and the door stay stopped too'),
        'Let the household in again with lemonfiber up',
    ));
    $screen = theUndoScreen(AStackThatPutsRunsBack::sayingInTurn(thatUpdateUndone(WhetherItWasRehearsed::Rehearsed), $refused));
    $screen->rehearse();
    $screen->whileItRuns();
    $screen->agree();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->toContain(
        __('stacks.run_back.refused'),
        'The household cannot come in',
        'jellyfin stays stopped',
        __('stacks.refusal.named', ['named' => 'Sam could not be removed again; the proxy and the door stay stopped too']),
        __('stacks.refusal.remedy', ['remedy' => 'Let the household in again with lemonfiber up']),
    )
        ->and($drawn)->not->toContain(__('stacks.run_back.did.all'))
        ->and($drawn)->not->toContain(whatThatUndoSays('did')[0]);
});

it('says a rehearsal with no answer left put nothing back, and starts again from the record', function (): void {
    $screen = theUndoScreen(AStackThatPutsRunsBack::saying(HowPuttingARunBackIsGoing::noOutcome()));
    $screen->rehearse();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($drawn)->toContain(__('stacks.run_back.no_rehearsal'), __('stacks.run_back.a_rehearsal_said'))
        ->and($drawn)->not->toContain(__('stacks.run_back.no_outcome'));
});

it('says the same on the record\'s own row', function (): void {
    $change = new HowTheRecordReads()->this(aRecordOfThatUpdate(), Instant::atEpochSeconds(AN_UPDATE_IS_UNDONE_AT))->moments[0]->changes[0];

    expect($change->updates[0]->plugin)->toBe('plugin-jellyfin')
        ->and($change->updates[0]->services[0]->accountsSaid)->toBe('stacks.run_back.update.would.accounts')
        ->and($change->updates[0]->services[1]->setAsideSaid)->toBe('')
        ->and($change->updates[0]->services[1]->accountsSaid)->toBe('');
});

it('tells an undo in both tenses in every language', function (string $locale, string $tense): void {
    app()->setLocale($locale);

    foreach (whatThatUndoSays($tense) as $line) {
        expect($line)->toBeString()
            ->and($line)->not->toMatch('/stacks\.run_back|:service|:plugin|:from|:to|:ago/');
    }
})->with(['en', 'nl'])->with(['would', 'did']);
