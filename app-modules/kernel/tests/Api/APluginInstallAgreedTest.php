<?php

declare(strict_types=1);

namespace Modules\Kernel\Tests\Api;

use function expect;
use function it;
use function iterator_to_array;

use Modules\Kernel\Api\APluginActWasNotRehearsed;
use Modules\Kernel\Api\APluginInstallAgreed;
use Modules\Kernel\Api\APluginSource;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Tests\Support\APluginAsItArrives;

it('is agreed only against a reading, never against the listing or what an install came to', function (): void {
    foreach ([APluginAsItArrives::theListing(), APluginAsItArrives::theInstall(), APluginAsItArrives::thePutBack()] as $notAReading) {
        expect(static fn(): APluginInstallAgreed => APluginInstallAgreed::after($notAReading, APluginSource::typed('tdarr'), PluginLines::none()))
            ->toThrow(APluginActWasNotRehearsed::class);
    }

    expect(APluginInstallAgreed::after(APluginAsItArrives::theReading(), APluginSource::typed('tdarr'), PluginLines::none())->source()->said())->toBe('tdarr');
});

it('agrees to an install never against a reading of updating or removing', function (): void {
    foreach ([APluginAsItArrives::theUpdateReading(), APluginAsItArrives::theRemovalReading()] as $notAnInstall) {
        expect(static fn(): APluginInstallAgreed => APluginInstallAgreed::after($notAnInstall, APluginSource::typed('tdarr'), PluginLines::none()))
            ->toThrow(APluginActWasNotRehearsed::class, 'Agreed to install a plugin');
    }
});

it('refuses a yes to installing against a reading that names no agreement to quote', function (): void {
    expect(static fn(): APluginInstallAgreed => APluginInstallAgreed::after(APluginAsItArrives::theReading(''), APluginSource::typed('tdarr'), PluginLines::none()))
        ->toThrow(APluginActWasNotRehearsed::class);
});

it('declines a credential whose standing this app has no word for, never approving it, so the install goes on without it', function (): void {
    $source = APluginSource::typed('tdarr');
    $offered = APluginInstallAgreed::after(APluginAsItArrives::theGrantingReading(), $source, PluginLines::under('approval', APluginAsItArrives::GRANT_APPROVAL));
    $somehow = APluginInstallAgreed::after(APluginAsItArrives::theGrantingReading(WhetherAGrantCrosses::Something), $source, PluginLines::under('approval', APluginAsItArrives::GRANT_APPROVAL));

    expect(iterator_to_array($offered->approved(), preserve_keys: false))->toContain(APluginAsItArrives::GRANT_APPROVAL)
        ->and(iterator_to_array($offered->declined(), preserve_keys: false))->toBe([])
        ->and(iterator_to_array($somehow->approved(), preserve_keys: false))->not->toContain(APluginAsItArrives::GRANT_APPROVAL)
        ->and(iterator_to_array($somehow->declined(), preserve_keys: false))->toBe([APluginAsItArrives::GRANT_APPROVAL]);
});
