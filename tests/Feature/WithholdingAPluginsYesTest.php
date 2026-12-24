<?php

declare(strict_types=1);

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\AnImageVouchedFor;
use Modules\Kernel\Api\APlaceholderForm;
use Modules\Kernel\Api\APlugin;
use Modules\Kernel\Api\ARecipe;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowAnImageIsVouchedFor;
use Modules\Kernel\Api\HowExtendingItIsGoing;
use Modules\Kernel\Api\ImageDigest;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\TheAnswersOutOfContract;
use Modules\Kernel\Api\TheImagesVouchedFor;
use Modules\Kernel\Api\TheInputsARecipeAsks;
use Modules\Kernel\Api\TheInstalledPlugins;
use Modules\Kernel\Api\ThePlugins;
use Modules\Kernel\Api\ThePluginSources;
use Modules\Kernel\Api\TheRecipes;
use Modules\Kernel\Api\TheRecipeSteps;
use Modules\Kernel\Api\TheValuesItCarries;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Kernel\Api\WhenARecipeRuns;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Operator\Internal\Screens\WhatExtendsThisStack;
use Tests\Support\APluginAsItArrives;
use Tests\Support\Fakes\AStackThatExtendsItself;
use Tests\Support\ThePluginsScreen;
use Tests\Support\WhatTheDeviceWouldDraw;

// A yes to installing, updating or running a recipe is not offered where what
// it agrees to is said in a word this app has no word for: the screen shows
// the word as something and says the app has to be updated, and agreeing
// anyway sends nothing.

function aMachineThatSaysSomethingElse(): Stack
{
    return Stack::of(
        StackId::of(Nonce::of(str_repeat('f', Nonce::SHORTEST))),
        StackName::of('The loft'),
        Address::of('https://192.168.1.42:8443'),
        Fingerprint::of(str_repeat('f', Fingerprint::CHARACTERS)),
    );
}

/** Tdarr, its image vouched for in a word this app has no word for. */
function tdarrVouchedForSomehow(): APlugin
{
    return APluginAsItArrives::held()->vouchingFor(TheImagesVouchedFor::of(
        AnImageVouchedFor::of(ServiceId::called('tdarr'), 'ghcr.io/haveagitgat/tdarr:2.1.0', ImageDigest::of('sha256:7a8b'), HowAnImageIsVouchedFor::Something, ''),
    ));
}

/**
 * A line of the catalogue, filled in.
 *
 * @param array<string, string> $with
 */
function aLineSaidElsewise(string $key, array $with = []): string
{
    $said = __($key, $with);

    return is_string($said) ? $said : '';
}

/** The plugins screen on a stack listing that, then answering with these. */
function thePluginsSayingSomethingElse(ThePlugins $listing, HowExtendingItIsGoing ...$answers): WhatExtendsThisStack
{
    $screen = ThePluginsScreen::on(aMachineThatSaysSomethingElse(), AStackThatExtendsItself::listing($listing, ...$answers));
    $screen->answer();

    return $screen;
}

it('withholds the install where the reading says something this app has no word for, says why, and sends nothing on a yes', function (): void {
    $extending = AStackThatExtendsItself::listing(APluginAsItArrives::theListing(), HowExtendingItIsGoing::underway(Job::named('j-1')), HowExtendingItIsGoing::done(APluginAsItArrives::aReadingOf(tdarrVouchedForSomehow())));
    $screen = ThePluginsScreen::on(aMachineThatSaysSomethingElse(), $extending);
    $screen->installOne();
    $screen->source = 'tdarr';
    $screen->rehearse();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->agree();

    expect($drawn->said())->toContain(aLineSaidElsewise(TheWordsForSomethingElse::SAID, ['because' => '']))
        ->and($drawn->said())->toContain(aLineSaidElsewise(TheWordsForSomethingElse::NOT_OFFERED))
        ->and($drawn->offers())->not->toContain(aLineSaidElsewise('plugins.install'))
        ->and($extending->asked())->toBe(['rehearse:tdarr', 'after:j-1'])
        ->and($screen->agreed)->toBeFalse();
});

it('withholds an update where its reading says something this app has no word for, and says why', function (): void {
    $screen = thePluginsSayingSomethingElse(
        APluginAsItArrives::theListing(),
        HowExtendingItIsGoing::underway(Job::named('j-1')),
        HowExtendingItIsGoing::done(APluginAsItArrives::anUpdateReadingOf(tdarrVouchedForSomehow())),
    );
    $screen->actOnTheRow('update', 0);
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);

    expect($drawn->said())->toContain(aLineSaidElsewise(TheWordsForSomethingElse::NOT_OFFERED))
        ->and($drawn->offers())->not->toContain(aLineSaidElsewise('plugins.update'));
});

it('lists a recipe run at a time this app has no word for with no run, saying the app has to be updated to run it', function (): void {
    $plugin = APlugin::named('tdarr', '2.1.0', 'Tdarr', APluginAsItArrives::held()->vouched(), TheRecipes::these(
        ARecipe::of('link', 'Point Tdarr at the library', '', TheRecipeSteps::these(), TheValuesItCarries::these(), WhenARecipeRuns::Something, TheInputsARecipeAsks::these()),
    ));
    $drawn = WhatTheDeviceWouldDraw::by(thePluginsSayingSomethingElse(ThePlugins::listed(TheInstalledPlugins::these($plugin), ThePluginSources::these(), TheAnswersOutOfContract::these())));

    expect($drawn->said())->toContain('Point Tdarr at the library', aLineSaidElsewise(TheWordsForSomethingElse::NOT_OFFERED))
        ->and($drawn->offers())->not->toContain(aLineSaidElsewise('plugins.run.run_it', ['title' => 'Point Tdarr at the library']));
});

it('withholds an update that reships a file holding a placeholder in a form this app has no word for, says why, and sends nothing on a yes', function (): void {
    $extending = AStackThatExtendsItself::listing(APluginAsItArrives::theListing(), HowExtendingItIsGoing::underway(Job::named('j-1')), HowExtendingItIsGoing::done(APluginAsItArrives::theReshippedUpdateReading(APlaceholderForm::Something)));
    $screen = ThePluginsScreen::on(aMachineThatSaysSomethingElse(), $extending);
    $screen->answer();
    $screen->actOnTheRow('update', 0);
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $asked = $extending->asked();
    $screen->agree();

    expect($drawn->said())->toContain(aLineSaidElsewise(TheWordsForSomethingElse::NOT_OFFERED))
        ->and($drawn->offers())->not->toContain(aLineSaidElsewise('plugins.update'))
        ->and($extending->asked())->toBe($asked)
        ->and(APluginAsItArrives::theReshippedUpdateReading()->isOffered())->toBeTrue()
        ->and(APluginAsItArrives::theReshippedUpdateReading(APlaceholderForm::Something)->isOffered())->toBeFalse();
});

it('offers no switch to hand over a credential whose standing this app has no word for, says why in its place, and declines it on the yes', function (): void {
    $extending = AStackThatExtendsItself::listing(APluginAsItArrives::theListing(), HowExtendingItIsGoing::underway(Job::named('j-1')), HowExtendingItIsGoing::done(APluginAsItArrives::theGrantingReading(WhetherAGrantCrosses::Something)));
    $screen = ThePluginsScreen::on(aMachineThatSaysSomethingElse(), $extending);
    $screen->installOne();
    $screen->source = 'tdarr';
    $screen->rehearse();
    $screen->whileItRuns();
    $drawn = WhatTheDeviceWouldDraw::by($screen);
    $screen->agree();

    expect($drawn->said())->toContain(aLineSaidElsewise(TheWordsForSomethingElse::NOT_OFFERED))
        ->and($drawn->offers())->not->toContain(aLineSaidElsewise('plugins.granting.approve', ['credential' => 'plex.token', 'plugin' => 'Tdarr']))
        ->and($extending->asked()[2] ?? '')->toEndWith(sprintf(' declined:%s', APluginAsItArrives::GRANT_APPROVAL))
        ->and($screen->answer()->install?->granting[0]->switch ?? 'withheld')->toBe('withheld')
        ->and(iterator_to_array(APluginAsItArrives::theGrantingReading()->approvals(), preserve_keys: false))->toContain(APluginAsItArrives::GRANT_APPROVAL)
        ->and(iterator_to_array(APluginAsItArrives::theGrantingReading(WhetherAGrantCrosses::Something)->approvals(), preserve_keys: false))->not->toContain(APluginAsItArrives::GRANT_APPROVAL);
});
