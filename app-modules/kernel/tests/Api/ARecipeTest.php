<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;

use Modules\Kernel\Api\ARecipe;
use Modules\Kernel\Api\NotAWordToSend;
use Modules\Kernel\Api\TheInputsARecipeAsks;
use Modules\Kernel\Api\TheRecipeSteps;
use Modules\Kernel\Api\TheValuesItCarries;
use Modules\Kernel\Api\WhenARecipeRuns;

it('is asked to run by its id, and refused where it runs at a time this app has no word for', function (): void {
    $recipe = static fn(WhenARecipeRuns $runs): ARecipe => ARecipe::of('link', 'Point Tdarr at the library', '', TheRecipeSteps::these(), TheValuesItCarries::these(), $runs, TheInputsARecipeAsks::these());

    expect($recipe(WhenARecipeRuns::Demand)->toRun())->toBe('link')
        ->and(static fn(): string => $recipe(WhenARecipeRuns::Something)->toRun())->toThrow(NotAWordToSend::class, 'A trigger this app has no word for');
});
