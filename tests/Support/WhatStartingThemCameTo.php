<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Kernel\Api\AContainerLeftOver;
use Modules\Kernel\Api\APortHeld;
use Modules\Kernel\Api\ARunStillGoing;
use Modules\Kernel\Api\AServiceLeftOut;
use Modules\Kernel\Api\AStackEdit;
use Modules\Kernel\Api\Form;
use Modules\Kernel\Api\Forms;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowTheCommandEnded;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheCommandLine;
use Modules\Kernel\Api\TheInstallsAStartOffers;
use Modules\Kernel\Api\ThePortsHeld;
use Modules\Kernel\Api\TheRunsStillGoing;
use Modules\Kernel\Api\TheServicesLeftOut;
use Modules\Kernel\Api\TheStackEdits;
use Modules\Kernel\Api\WhatAVerbLeftAsItWas;
use Modules\Kernel\Api\WhatElseAVerbSaid;
use Modules\Kernel\Api\WhatFollowedTheAct;
use Modules\Kernel\Api\WhatItWouldNeed;
use Modules\Kernel\Api\WhatTheVerbCameTo;
use Modules\Kernel\Api\WhereAServiceEndedUp;
use Modules\Kernel\Api\WhereTheServicesEndedUp;
use Modules\Kernel\Api\WhetherItWasRehearsed;

/**
 * What starting a set of forms came to, for a start and for a switch alike.
 */
final readonly class WhatStartingThemCameTo
{
    /** The last line the command of a start that failed wrote. */
    public const string WHAT_IT_WROTE = 'no such image: sonarr';

    /** A start with nothing more to say of it: one carried out brought everything up. */
    public static function plainly(WhetherItWasRehearsed $was): WhatTheVerbCameTo
    {
        $came = WhatTheVerbCameTo::reported(
            $was,
            WhereTheServicesEndedUp::of(),
            TheServicesLeftOut::of(),
            ThePortsHeld::of(),
            TheStackEdits::none(),
            TheCommandLine::of('docker', 'compose', 'up', '-d'),
            HowTheCommandEnded::succeeded(),
        );

        return $was === WhetherItWasRehearsed::CarriedOut ? $came->amountingTo(HowTheStackIsRunning::Active) : $came;
    }

    /** A start whose command failed, with what it wrote and a step left by what was done before it. */
    public static function failing(string $wrote = self::WHAT_IT_WROTE): WhatTheVerbCameTo
    {
        return WhatTheVerbCameTo::reported(
            WhetherItWasRehearsed::CarriedOut,
            WhereTheServicesEndedUp::of(),
            TheServicesLeftOut::of(),
            ThePortsHeld::of(),
            TheStackEdits::none(),
            TheCommandLine::of('docker', 'compose', 'up', '-d'),
            HowTheCommandEnded::failed($wrote),
        )->saying(WhatElseAVerbSaid::these(AStepLeftUnsettled::afterTheAct(), TheInstallsAStartOffers::these(), PluginLines::none(), ''));
    }

    /** A rehearsal of a start that offers these installs. */
    public static function offeringToInstall(TheInstallsAStartOffers $installs): WhatTheVerbCameTo
    {
        return self::plainly(WhetherItWasRehearsed::Rehearsed)->saying(
            WhatElseAVerbSaid::these(WhatFollowedTheAct::nothing(), $installs, PluginLines::none(), ''),
        );
    }

    /** A start that came to something under every heading an operator has to know of. */
    public static function withEverythingToSay(): WhatTheVerbCameTo
    {
        return WhatTheVerbCameTo::reported(
            WhetherItWasRehearsed::CarriedOut,
            WhereTheServicesEndedUp::of(WhereAServiceEndedUp::as('Sonarr', HowAServiceRuns::Stopped)),
            TheServicesLeftOut::of(AServiceLeftOut::needing(ServiceId::called('qbittorrent'), 'qBittorrent', WhatItWouldNeed::Torrent, Forms::these(Form::called('library')))),
            ThePortsHeld::of(APortHeld::of(8989, 'sonarr', 'media-server')),
            TheStackEdits::these(AStackEdit::at('compose.yaml', "- image: mine\n+ image: ours\n")),
            TheCommandLine::of('docker', 'compose', '--profile', 'library', 'up', '-d'),
            HowTheCommandEnded::succeeded(),
        )->amountingTo(HowTheStackIsRunning::Partial)->saying(
            WhatElseAVerbSaid::these(AStepLeftUnsettled::afterTheAct(), TheInstallsAStartOffers::these(), PluginLines::under('unrendered', 'jellyfin'), 'the render group was not asked')
                ->proving(WhatAFirstStartClaimed::asHeld())
                ->leaving(WhatAVerbLeftAsItWas::missing('Live TV in a browser stopped', AContainerLeftOver::of('lazylibrarian', 'docker rm -f lazylibrarian')->withoutItsNetwork())
                    ->outsideTheirFence(Services::these(ServiceId::called('prowlarr')))
                    ->goingOn(TheRunsStillGoing::these(ARunStillGoing::of(ServiceId::called('recyclarr'), 'docker stop recyclarr-run')))),
        );
    }
}
