<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\ACredentialHeld;
use Modules\Kernel\Api\AGrantAsked;
use Modules\Kernel\Api\AGrantEnded;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\AnUpdate;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\APluginInstall;
use Modules\Kernel\Api\APluginRemoval;
use Modules\Kernel\Api\ARunPutBack;
use Modules\Kernel\Api\ChangesAndWhy;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\Remarks;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheAnswersOutOfContract;
use Modules\Kernel\Api\TheCapabilitiesLeftUnfilled;
use Modules\Kernel\Api\TheContestsLeft;
use Modules\Kernel\Api\TheCredentialGrants;
use Modules\Kernel\Api\TheCredentialsHeld;
use Modules\Kernel\Api\TheGrantsAsked;
use Modules\Kernel\Api\TheGrantsEnded;
use Modules\Kernel\Api\TheInstalledPlugins;
use Modules\Kernel\Api\ThePluginChanges;
use Modules\Kernel\Api\ThePlugins;
use Modules\Kernel\Api\ThePluginSources;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheSettingsItOverrides;
use Modules\Kernel\Api\TheShapesTaken;
use Modules\Kernel\Api\TheUpstreamsWritten;
use Modules\Kernel\Api\TheVersionsItMovesBetween;
use Modules\Kernel\Api\WhatAnEndLeaves;
use Modules\Kernel\Api\WhatAnInstallChanges;
use Modules\Kernel\Api\WhatPuttingTheOldVersionBackCameTo;
use Modules\Kernel\Api\WhatTheChecksMade;
use Modules\Kernel\Api\WhatTheStoreProtects;
use Modules\Kernel\Api\WhatUsesIt;
use Modules\Kernel\Api\WhatWentBack;
use Modules\Kernel\Api\WhereACredentialStands;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Kernel\Api\WhoMadeACredential;

/**
 * The operator's own Usenet provider password and its grant to Tdarr, in each place a reading of the plugins names one.
 *
 * It is known by the setting it is held under and by what the credentials
 * read calls that setting; no value of it is written here or anywhere.
 */
final readonly class YoursOnAPlugin
{
    /** The setting it is held under. */
    public const string SETTING = 'USENET_PASS';

    /** What the credentials read calls it. */
    public const string NAME = 'Usenet provider password';

    /** The line a reading asks its grant to Tdarr by. */
    public const string GRANT_APPROVAL = 'USENET_PASS@tdarr';

    /** Its grant to Tdarr, whose service `tdarr-node` is handed it. */
    public static function granted(): ACredentialGrant
    {
        return ACredentialGrant::ofTheOperators(APluginId::called('tdarr'), self::SETTING, 'usenet', AMomentAsWritten::inSeconds(''))->askedBy(ServiceId::called('tdarr-node'));
    }

    /** The same grant, not given yet. */
    public static function waiting(): ACredentialGrant
    {
        return self::granted()->standing(WhetherAGrantCrosses::Waiting);
    }

    /** The credentials read holding it, with these grants. */
    public static function held(ACredentialGrant ...$grants): TheCredentialsHeld
    {
        return TheCredentialsHeld::of(
            WhatTheStoreProtects::said('Plain files readable only by you', Remarks::of(), Remarks::of()),
            TheCredentialGrants::of(...$grants),
            ACredentialHeld::described(self::NAME, self::SETTING, WhereACredentialStands::Active, WhoMadeACredential::Operator, WhatUsesIt::of('sabnzbd'), ''),
        );
    }

    /** The credentials read of a stack that lists no credential. */
    public static function heldNowhere(): TheCredentialsHeld
    {
        return TheCredentialsHeld::of(WhatTheStoreProtects::said('Plain files readable only by you', Remarks::of(), Remarks::of()), TheCredentialGrants::of());
    }

    /** Its grant ended, which Tdarr may still hold. */
    public static function ended(): TheGrantsEnded
    {
        return TheGrantsEnded::these(AGrantEnded::of(self::granted(), WhatAnEndLeaves::said(held: true, rotate: '')));
    }

    /** Tdarr installed, with it declined at the install. */
    public static function declinedOnTheListing(): ThePlugins
    {
        return ThePlugins::listed(
            TheInstalledPlugins::these(APluginAsItArrives::held()->holding(TheCredentialGrants::of(self::waiting()))),
            ThePluginSources::these(),
            TheAnswersOutOfContract::these(),
        );
    }

    /** A reading that would hand it to Tdarr. */
    public static function askedByAnInstall(): ThePlugins
    {
        return self::about(self::anInstall(asked: true));
    }

    /** A reading whose install ends its grant. */
    public static function endedByAnInstall(): ThePlugins
    {
        return self::about(self::anInstall(ended: true));
    }

    /** An install that declined it. */
    public static function declinedByAnInstall(): ThePlugins
    {
        return self::about(self::anInstall(declined: true));
    }

    /** An install put back, which gave it again. */
    public static function givenAgainByAnInstall(): ThePlugins
    {
        return self::about(APluginInstall::putBack(APluginAsItArrives::held(), self::changing(), TheProofs::these(), WhatTheChecksMade::notAsked(), self::wentBack(given: true)));
    }

    /** An update whose install would hand it over. */
    public static function askedByAnUpdate(): ThePlugins
    {
        return self::about(self::anUpdate(self::anInstall(asked: true), self::wentBack()));
    }

    /** An update whose going back gave it again. */
    public static function givenAgainByAnUpdate(): ThePlugins
    {
        return self::about(self::anUpdate(self::anInstall(), self::wentBack(given: true)));
    }

    /** A removal that ends its grant. */
    public static function endedByARemoval(): ThePlugins
    {
        return self::about(self::aRemoval(self::wentBack(), self::ended()));
    }

    /** A removal whose going back ended its grant. */
    public static function endedByARemovalGoingBack(): ThePlugins
    {
        return self::about(self::aRemoval(self::wentBack(ended: true), TheGrantsEnded::these()));
    }

    /** An install, an update and a removal that touch no grant of it. */
    public static function untouched(): ThePlugins
    {
        return self::about(self::anUpdate(self::anInstall(), self::wentBack()));
    }

    private static function about(APluginInstall|AnUpdate|APluginRemoval $about): ThePlugins
    {
        return ThePlugins::about(TheInstalledPlugins::these(APluginAsItArrives::held()), ThePluginSources::these(), APluginAsItArrives::AGREEMENT, $about);
    }

    private static function anInstall(bool $asked = false, bool $ended = false, bool $declined = false): APluginInstall
    {
        $would = $declined ? APluginAsItArrives::held()->holding(TheCredentialGrants::of(self::waiting())) : APluginAsItArrives::held();

        return APluginInstall::reported($would, recorded: false, changing: self::changing($asked, $ended), proofs: TheProofs::these(), checks: WhatTheChecksMade::notAsked());
    }

    private static function changing(bool $asked = false, bool $ended = false): WhatAnInstallChanges
    {
        $granting = $asked ? TheGrantsAsked::these(AGrantAsked::of(self::granted(), self::GRANT_APPROVAL)) : TheGrantsAsked::these();

        return WhatAnInstallChanges::these(ThePluginChanges::these(), TheContestsLeft::these(), TheSettingsItOverrides::these(), TheShapesTaken::these(), $granting, TheUpstreamsWritten::these(), TheServicesWaiting::none())
            ->ending($ended ? self::ended() : TheGrantsEnded::these());
    }

    private static function anUpdate(APluginInstall $install, ARunPutBack $wentBack): AnUpdate
    {
        return AnUpdate::reported('tdarr', TheVersionsItMovesBetween::of('2.1.0', '2.2.0'), PluginLines::none(), $install, $wentBack, '', WhatPuttingTheOldVersionBackCameTo::notNeeded());
    }

    private static function aRemoval(ARunPutBack $wentBack, TheGrantsEnded $ended): APluginRemoval
    {
        return APluginRemoval::reported('tdarr', PluginLines::none(), TheCapabilitiesLeftUnfilled::these(), removed: false, wentBack: $wentBack, ended: $ended);
    }

    private static function wentBack(bool $ended = false, bool $given = false): ARunPutBack
    {
        return ARunPutBack::reported(WhetherItWasRehearsed::CarriedOut, WhatWentBack::these(), ChangesAndWhy::these(), ChangesAndWhy::these())->touchingGrants(
            $ended ? self::ended() : TheGrantsEnded::these(),
            $given ? TheCredentialGrants::of(self::granted()) : TheCredentialGrants::of(),
        );
    }
}
