<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\APluginActWasNotRehearsed;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\ARecipe;
use Modules\Kernel\Api\ARecipeRun;
use Modules\Kernel\Api\ARecipeRunAgreed;
use Modules\Kernel\Api\NotAWordToSend;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\TheInputsARecipeAsks;
use Modules\Kernel\Api\TheInstalledPlugins;
use Modules\Kernel\Api\ThePlugins;
use Modules\Kernel\Api\ThePluginSources;
use Modules\Kernel\Api\TheRecipeSteps;
use Modules\Kernel\Api\TheValuesItCarries;
use Modules\Kernel\Api\WhenARecipeRuns;
use Tests\Support\ARecipeRunAsItArrives;

it('refuses a yes to running a recipe against a reading that names no agreement to quote', function (): void {
    expect(static fn(): ARecipeRunAgreed => ARecipeRunAgreed::after(ARecipeRunAsItArrives::theAnswer(ran: false, agreement: ''), ARecipeRunAsItArrives::thePlugin(), ARecipeRunAsItArrives::theRecipe(), PluginLines::none()))
        ->toThrow(APluginActWasNotRehearsed::class);
});

it('refuses a yes to running a recipe whose trigger this app has no word for, before anything is sent', function (): void {
    $recipe = ARecipe::of('resync', 'Ask Plex to look again', '', TheRecipeSteps::these(), TheValuesItCarries::these(), WhenARecipeRuns::Something, TheInputsARecipeAsks::these());
    $reading = ThePlugins::about(TheInstalledPlugins::these(ARecipeRunAsItArrives::thePlugin()), ThePluginSources::these(), 'r-1', ARecipeRun::rehearsed(APluginId::called('tdarr'), $recipe));

    expect($recipe->isOffered())->toBeFalse()
        ->and($reading->isOffered())->toBeFalse()
        ->and(ARecipeRunAsItArrives::theRecipe()->isOffered())->toBeTrue()
        ->and(static fn(): ARecipeRunAgreed => ARecipeRunAgreed::after($reading, ARecipeRunAsItArrives::thePlugin(), $recipe, PluginLines::none()))
        ->toThrow(NotAWordToSend::class, 'A trigger this app has no word for')
        ->and(static fn(): ARecipeRunAgreed => ARecipeRunAgreed::after($reading, ARecipeRunAsItArrives::thePlugin(), ARecipe::of('resync', 'Ask Plex to look again', '', TheRecipeSteps::these(), TheValuesItCarries::these(), WhenARecipeRuns::Demand, TheInputsARecipeAsks::these()), PluginLines::none()))
        ->toThrow(NotAWordToSend::class, 'A trigger this app has no word for');
});
