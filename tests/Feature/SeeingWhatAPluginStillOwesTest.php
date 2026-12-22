<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\APlugin;
use Modules\Kernel\Api\AProofOwed;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowExtendingItIsGoing;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheAnswersOutOfContract;
use Modules\Kernel\Api\TheInstalledPlugins;
use Modules\Kernel\Api\ThePlugins;
use Modules\Kernel\Api\ThePluginSources;
use Modules\Kernel\Api\TheProofsOwed;
use Modules\Operator\Internal\Screens\WhatExtendsThisStack;
use Tests\Support\APluginAsItArrives;
use Tests\Support\Fakes\AStackThatExtendsItself;
use Tests\Support\ThePluginsScreen;
use Tests\Support\WhatTheDeviceWouldDraw;

// The proofs a plugin owes: asked of a service held back until the operator
// gives what it needs, owed until then, and never drawn as passed or failed.

/** Tdarr, owing one proof its record declares and one it declares nothing about. Named for this file. */
function tdarrOwing(): APlugin
{
    return APluginAsItArrives::held()->owing(TheProofsOwed::of(
        AProofOwed::of('answers', 'The API answers its key', 'tdarr-node'),
        AProofOwed::of('contract', '', ''),
    ));
}

/** The screen, signed in, in front of this stack. Named for this file. */
function theOwingScreen(AStackThatExtendsItself $extending): WhatExtendsThisStack
{
    return ThePluginsScreen::on(
        Stack::of(
            StackId::of(Nonce::of(str_repeat('e', Nonce::SHORTEST))),
            StackName::of('The loft'),
            Address::of('https://192.168.1.42:8443'),
            Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
        ),
        $extending,
    );
}

/**
 * A line of the plugins catalogue, filled in. Named for this file.
 *
 * @param array<string, string> $with
 */
function anOwingLine(string $key, array $with = []): string
{
    $said = __($key, $with);

    return is_string($said) ? $said : '';
}

/**
 * The lines that draw Tdarr's proofs owed. Named for this file.
 *
 * @return list<string>
 */
function theOwedLines(): array
{
    return [
        anOwingLine('plugins.owed.heading'),
        anOwingLine('plugins.owed.proof_of', ['proof' => 'The API answers its key', 'service' => 'tdarr-node']),
        'contract',
        anOwingLine('plugins.owed.why'),
    ];
}

it('draws each proof an installed plugin owes by its title and service, by its id where it declares none, and as neither passed nor failed', function (): void {
    $screen = theOwingScreen(AStackThatExtendsItself::listing(ThePlugins::listed(TheInstalledPlugins::these(tdarrOwing()), ThePluginSources::these(), TheAnswersOutOfContract::these())));
    $screen->answer();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(...theOwedLines())
        ->and($said)->not->toContain(anOwingLine('plugins.proof.passed'))
        ->and($said)->not->toContain(anOwingLine('plugins.proof.failed'));
});

it('draws no proof owed for a plugin that owes none', function (): void {
    $screen = theOwingScreen(AStackThatExtendsItself::listing(APluginAsItArrives::theListing()));
    $screen->answer();

    expect(WhatTheDeviceWouldDraw::by($screen)->said())->not->toContain(anOwingLine('plugins.owed.heading'));
});

it('draws the proofs a rehearsed install would leave owed apart from the proofs it would ask', function (): void {
    $screen = theOwingScreen(AStackThatExtendsItself::listing(APluginAsItArrives::theListing(), HowExtendingItIsGoing::underway(Job::named('j-1')), HowExtendingItIsGoing::done(APluginAsItArrives::aReadingOf(tdarrOwing()))));
    $screen->installOne();
    $screen->source = 'tdarr';
    $screen->rehearse();
    $screen->whileItRuns();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(anOwingLine('plugins.rehearsal'))
        ->and($said)->toContain(...theOwedLines())
        ->and($said)->toContain(anOwingLine('plugins.proofs'))
        ->and($said)->toContain(anOwingLine('plugins.proof.not_asked'));
});

it('says an install that held while owing proofs held the proofs it was asked, and never that every proof held', function (): void {
    $screen = theOwingScreen(AStackThatExtendsItself::listing(
        APluginAsItArrives::theListing(),
        HowExtendingItIsGoing::underway(Job::named('j-1')),
        HowExtendingItIsGoing::done(APluginAsItArrives::aReadingOf(tdarrOwing())),
        HowExtendingItIsGoing::underway(Job::named('j-2')),
        HowExtendingItIsGoing::done(APluginAsItArrives::theInstallOf(tdarrOwing())),
    ));
    $screen->installOne();
    $screen->source = 'tdarr';
    $screen->rehearse();
    $screen->whileItRuns();
    $screen->answer();
    $screen->approve(0);
    $screen->agree();
    $screen->whileItRuns();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(anOwingLine('plugins.installed_it_owing'))
        ->and($said)->not->toContain(anOwingLine('plugins.installed_it'))
        ->and($said)->toContain(...theOwedLines());
});

it('says an update that held while owing proofs held the proofs it was asked, and never that every proof held', function (): void {
    $screen = theOwingScreen(AStackThatExtendsItself::listing(
        APluginAsItArrives::theListing(),
        HowExtendingItIsGoing::underway(Job::named('j-1')),
        HowExtendingItIsGoing::done(APluginAsItArrives::anUpdateReadingOf(tdarrOwing())),
        HowExtendingItIsGoing::underway(Job::named('j-2')),
        HowExtendingItIsGoing::done(APluginAsItArrives::theUpdateOf(tdarrOwing())),
    ));
    $screen->answer();
    $screen->actOnTheRow('update', 0);
    $screen->whileItRuns();
    $screen->answer();
    $screen->approve(0);
    $screen->agree();
    $screen->whileItRuns();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(anOwingLine('plugins.updated_it_owing'))
        ->and($said)->not->toContain(anOwingLine('plugins.updated_it'))
        ->and($said)->toContain(...theOwedLines());
});

it('says an update that held owing nothing held every proof', function (): void {
    $screen = theOwingScreen(AStackThatExtendsItself::listing(
        APluginAsItArrives::theListing(),
        HowExtendingItIsGoing::underway(Job::named('j-1')),
        HowExtendingItIsGoing::done(APluginAsItArrives::theUpdateReading()),
        HowExtendingItIsGoing::underway(Job::named('j-2')),
        HowExtendingItIsGoing::done(APluginAsItArrives::theUpdateOf(APluginAsItArrives::held())),
    ));
    $screen->answer();
    $screen->actOnTheRow('update', 0);
    $screen->whileItRuns();
    $screen->answer();
    $screen->approve(0);
    $screen->agree();
    $screen->whileItRuns();
    $said = WhatTheDeviceWouldDraw::by($screen)->said();

    expect($said)->toContain(anOwingLine('plugins.updated_it'))
        ->and($said)->not->toContain(anOwingLine('plugins.updated_it_owing'))
        ->and($said)->not->toContain(anOwingLine('plugins.owed.heading'));
});
