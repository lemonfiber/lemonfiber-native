<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\AFileReshipped;
use Modules\Kernel\Api\AnImageVouchedFor;
use Modules\Kernel\Api\APlaceholder;
use Modules\Kernel\Api\APlaceholderForm;
use Modules\Kernel\Api\APlugin;
use Modules\Kernel\Api\APluginChange;
use Modules\Kernel\Api\APluginInstall;
use Modules\Kernel\Api\APluginInstallAgreed;
use Modules\Kernel\Api\APluginSource;
use Modules\Kernel\Api\APluginUpdateAgreed;
use Modules\Kernel\Api\ARecipe;
use Modules\Kernel\Api\AYesBesideAnInstall;
use Modules\Kernel\Api\HowAnImageIsVouchedFor;
use Modules\Kernel\Api\ImageDigest;
use Modules\Kernel\Api\NotAWordToSend;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheContestsLeft;
use Modules\Kernel\Api\TheFilesReshipped;
use Modules\Kernel\Api\TheGrantsAsked;
use Modules\Kernel\Api\TheImagesVouchedFor;
use Modules\Kernel\Api\TheInputsARecipeAsks;
use Modules\Kernel\Api\ThePlaceholders;
use Modules\Kernel\Api\ThePluginChanges;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheRecipes;
use Modules\Kernel\Api\TheRecipeSteps;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheSettingsItOverrides;
use Modules\Kernel\Api\TheShapesTaken;
use Modules\Kernel\Api\TheSigners;
use Modules\Kernel\Api\TheUpstreamsWritten;
use Modules\Kernel\Api\TheValuesItCarries;
use Modules\Kernel\Api\WhatAChangePuts;
use Modules\Kernel\Api\WhatAnInstallChanges;
use Modules\Kernel\Api\WhatTheChecksMade;
use Modules\Kernel\Api\WhenARecipeRuns;
use Tests\Support\APluginAsItArrives;

/** A reading of installing that plugin, making that change. */
function aReadingMaking(APlugin $would, APluginChange $change): APluginInstall
{
    return APluginInstall::reported(
        $would,
        recorded: false,
        changing: WhatAnInstallChanges::these(ThePluginChanges::these($change), TheContestsLeft::these(), TheSettingsItOverrides::these(), TheShapesTaken::these(), TheGrantsAsked::these(), TheUpstreamsWritten::these(), TheServicesWaiting::none()),
        proofs: TheProofs::these(),
        checks: WhatTheChecksMade::notAsked(),
    );
}

/** A change writing a starting file whose one placeholder is written in that form. */
function aStartingFileIn(APlaceholderForm $form): APluginChange
{
    return APluginChange::at('/srv/lemonfiber/plugins/tdarr/start.env', WhatAChangePuts::Starting)->naming(ThePlaceholders::these(APlaceholder::naming('tdarr.key', $form)));
}

it('offers a yes only where every change, placeholder, image and recipe trigger is a word this app has', function (APlugin $would, APluginChange $change, bool $offered): void {
    expect(AYesBesideAnInstall::isOffered(aReadingMaking($would, $change)))->toBe($offered);
})->with([
    'all words this app has' => [APluginAsItArrives::held(), aStartingFileIn(APlaceholderForm::Pbkdf2), true],
    'a change putting something' => [APluginAsItArrives::held(), APluginChange::at('/srv/lemonfiber/plugins/tdarr/link', WhatAChangePuts::Something), false],
    'a placeholder in some form' => [APluginAsItArrives::held(), aStartingFileIn(APlaceholderForm::Something), false],
    'an image vouched for somehow' => [APluginAsItArrives::held()->vouchingFor(TheImagesVouchedFor::of(AnImageVouchedFor::of(ServiceId::called('tdarr'), 'ghcr.io/haveagitgat/tdarr:2.1.0', ImageDigest::of('sha256:7a8b'), HowAnImageIsVouchedFor::Something, ''))), aStartingFileIn(APlaceholderForm::Plain), false],
    'a recipe running at some time' => [APlugin::named('tdarr', '2.1.0', 'Tdarr', APluginAsItArrives::held()->vouched(), TheRecipes::these(ARecipe::of('link', 'Point Tdarr at the library', '', TheRecipeSteps::these(), TheValuesItCarries::these(), WhenARecipeRuns::Something, TheInputsARecipeAsks::these()))), aStartingFileIn(APlaceholderForm::Plain), false],
]);

it('refuses a yes to installing or updating where the reading says something this app has no word for, before anything is sent', function (): void {
    $would = APluginAsItArrives::held()->vouchingFor(TheImagesVouchedFor::of(AnImageVouchedFor::of(ServiceId::called('tdarr'), 'ghcr.io/haveagitgat/tdarr:2.1.0', ImageDigest::of('sha256:7a8b'), HowAnImageIsVouchedFor::Something, '')));

    expect(APluginAsItArrives::aReadingOf($would)->isOffered())->toBeFalse()
        ->and(APluginAsItArrives::theReading()->isOffered())->toBeTrue()
        ->and(APluginAsItArrives::theRemovalReading()->isOffered())->toBeTrue()
        ->and(static fn(): APluginInstallAgreed => APluginInstallAgreed::after(APluginAsItArrives::aReadingOf($would), APluginSource::typed('tdarr'), PluginLines::none()))
        ->toThrow(NotAWordToSend::class, 'A change, image or placeholder this app has no word for')
        ->and(static fn(): APluginUpdateAgreed => APluginUpdateAgreed::after(APluginAsItArrives::anUpdateReadingOf($would), APluginAsItArrives::held(), PluginLines::none(), TheSigners::of()))
        ->toThrow(NotAWordToSend::class, 'A change, image or placeholder this app has no word for');
});

it('offers a yes beside an update only where every file it reships had and gets placeholders in forms this app has', function (): void {
    $plain = AFileReshipped::at('/srv/lemonfiber/config.xml', ThePlaceholders::these(APlaceholder::naming('api_key', APlaceholderForm::Plain)), ThePlaceholders::these());
    $was = AFileReshipped::at('/srv/lemonfiber/config.xml', ThePlaceholders::these(APlaceholder::naming('api_key', APlaceholderForm::Something)), ThePlaceholders::these());
    $becomes = AFileReshipped::at('/srv/lemonfiber/config.xml', ThePlaceholders::these(), ThePlaceholders::these(APlaceholder::naming('api_key', APlaceholderForm::Something)));

    expect([$plain->isOffered(), $was->isOffered(), $becomes->isOffered()])->toBe([true, false, false])
        ->and([TheFilesReshipped::these()->areOffered(), TheFilesReshipped::these($plain)->areOffered(), TheFilesReshipped::these($plain, $becomes)->areOffered()])->toBe([true, true, false]);
});
