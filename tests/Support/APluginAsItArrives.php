<?php

declare(strict_types=1);

namespace Tests\Support;

use function is_array;

use Modules\Kernel\Api\ACapabilityLeftContested;
use Modules\Kernel\Api\ACapabilityLeftUnfilled;
use Modules\Kernel\Api\ACapabilityStillFilled;
use Modules\Kernel\Api\AChangeAndWhy;
use Modules\Kernel\Api\AChangePutBack;
use Modules\Kernel\Api\ACredentialGrant;
use Modules\Kernel\Api\AFileReshipped;
use Modules\Kernel\Api\AGrantAsked;
use Modules\Kernel\Api\AGrantEnded;
use Modules\Kernel\Api\AMomentAsWritten;
use Modules\Kernel\Api\AnAdapterWritingItsUpstream;
use Modules\Kernel\Api\AnAnswerOutOfContract;
use Modules\Kernel\Api\AnUpdate;
use Modules\Kernel\Api\APlaceholder;
use Modules\Kernel\Api\APlaceholderForm;
use Modules\Kernel\Api\APlugin;
use Modules\Kernel\Api\APluginChange;
use Modules\Kernel\Api\APluginId;
use Modules\Kernel\Api\APluginInstall;
use Modules\Kernel\Api\APluginRemoval;
use Modules\Kernel\Api\APluginReproof;
use Modules\Kernel\Api\APrivilegedShape;
use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\ARecipe;
use Modules\Kernel\Api\ARecipeStep;
use Modules\Kernel\Api\ARunPutBack;
use Modules\Kernel\Api\AServiceWaiting;
use Modules\Kernel\Api\ASettingItOverrides;
use Modules\Kernel\Api\AShapeTaken;
use Modules\Kernel\Api\ASourceAsked;
use Modules\Kernel\Api\AValueItCarries;
use Modules\Kernel\Api\Capability;
use Modules\Kernel\Api\ChangesAndWhy;
use Modules\Kernel\Api\HowItsSourceStands;
use Modules\Kernel\Api\PluginLines;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\TheAnswersOutOfContract;
use Modules\Kernel\Api\TheCapabilitiesLeftUnfilled;
use Modules\Kernel\Api\TheCapabilitiesStillFilled;
use Modules\Kernel\Api\TheContestsLeft;
use Modules\Kernel\Api\TheCredentialGrants;
use Modules\Kernel\Api\TheFilesReshipped;
use Modules\Kernel\Api\TheGrantsAsked;
use Modules\Kernel\Api\TheGrantsEnded;
use Modules\Kernel\Api\TheInputsARecipeAsks;
use Modules\Kernel\Api\TheInstalledPlugins;
use Modules\Kernel\Api\ThePlaceholders;
use Modules\Kernel\Api\ThePluginChanges;
use Modules\Kernel\Api\ThePlugins;
use Modules\Kernel\Api\ThePluginSources;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheRecipes;
use Modules\Kernel\Api\TheRecipeSteps;
use Modules\Kernel\Api\TheServicesWaiting;
use Modules\Kernel\Api\TheSettingsItOverrides;
use Modules\Kernel\Api\TheShapesTaken;
use Modules\Kernel\Api\TheUpstreamsWritten;
use Modules\Kernel\Api\TheValuesItCarries;
use Modules\Kernel\Api\TheVersionsItMovesBetween;
use Modules\Kernel\Api\WhatAChangePuts;
use Modules\Kernel\Api\WhatAnEndLeaves;
use Modules\Kernel\Api\WhatAnInstallChanges;
use Modules\Kernel\Api\WhatAProofCameTo;
use Modules\Kernel\Api\WhatAServiceWaitsFor;
use Modules\Kernel\Api\WhatGoingBackDoes;
use Modules\Kernel\Api\WhatPuttingTheOldVersionBackCameTo;
use Modules\Kernel\Api\WhatTheChecksMade;
use Modules\Kernel\Api\WhatVouchesForAPlugin;
use Modules\Kernel\Api\WhatWentBack;
use Modules\Kernel\Api\WhenARecipeRuns;
use Modules\Kernel\Api\WhetherAFillerRuns;
use Modules\Kernel\Api\WhetherAGrantCrosses;
use Modules\Kernel\Api\WhetherItWasRehearsed;

/**
 * One plugin, Tdarr, as a stack sends it and as this app holds it, in each of the states an install passes through.
 *
 * The two halves are written side by side so a contract test can hold the
 * adapter's reading of the wire against the fake's kernel values, and a
 * screen's test can stand on the same plugin.
 *
 * Every word is an ordinary one: nothing here is a secret.
 */
final readonly class APluginAsItArrives
{
    /** The reading's name. */
    public const string AGREEMENT = 'tdarr-2.1.0-1-change-1-pair';

    /** The one approval its recipe asks for. */
    public const string APPROVAL = 'library@hooks.example.com';

    /** What approving the egress guard's shape for its one service is written as. */
    public const string SHAPE_APPROVAL = 'egress-guard@gluetun';

    /** The line the reading asks the grant of Plex's token to Tdarr by. */
    public const string GRANT_APPROVAL = 'plex.token@tdarr';

    /** The command the stack names for replacing the token a grant ended on. */
    public const string ROTATE = 'lemonfiber credentials --rotate jellyfin.key';

    /**
     * Tdarr, as a record on the wire holds it.
     *
     * @return array<string, mixed>
     */
    public static function onTheWire(): array
    {
        return [
            'plugin' => 'tdarr',
            'version' => '2.1.0',
            'name' => 'Tdarr',
            'services' => [],
            'from' => 'tdarr',
            'signed' => 'the catalogue key SHA256:abc',
            'declared' => ['reviewed' => true, 'upstream' => 'https://github.com/HaveAGitGat/Tdarr', 'license' => 'GPL-3.0'],
            'recipes' => [[
                'id' => 'link',
                'title' => 'Point Tdarr at the library',
                'why' => 'So it can transcode what arrives',
                'steps' => [
                    ['id' => 'ask', 'method' => 'POST', 'to' => 'sonarr', 'path' => '/api/v3/notification', 'native' => 'servarr'],
                    ['id' => 'tell', 'method' => 'POST', 'to' => 'hooks.example.com', 'path' => '/hook', 'native' => null],
                ],
                'pairs' => [
                    ['value' => 'api_key', 'origin' => 'credential-store', 'to' => 'tdarr'],
                    ['value' => 'library', 'origin' => 'stack-service', 'to' => 'hooks.example.com', 'approval' => self::APPROVAL],
                ],
            ]],
        ];
    }

    /** Tdarr, as this app holds it. */
    public static function held(): APlugin
    {
        return APlugin::named(
            'tdarr',
            '2.1.0',
            'Tdarr',
            WhatVouchesForAPlugin::recorded('tdarr', '', 'the catalogue key SHA256:abc', reviewed: true, upstream: 'https://github.com/HaveAGitGat/Tdarr', licence: 'GPL-3.0'),
            TheRecipes::these(ARecipe::of(
                'link',
                'Point Tdarr at the library',
                'So it can transcode what arrives',
                TheRecipeSteps::these(
                    ARecipeStep::calling('ask', 'POST', 'sonarr', '/api/v3/notification', 'servarr'),
                    ARecipeStep::calling('tell', 'POST', 'hooks.example.com', '/hook', ''),
                ),
                TheValuesItCarries::these(
                    AValueItCarries::listed('api_key', 'credential-store', 'tdarr', '', '', ''),
                    AValueItCarries::listed('library', 'stack-service', 'hooks.example.com', self::APPROVAL, '', ''),
                ),
                WhenARecipeRuns::Install,
                TheInputsARecipeAsks::these(),
            )),
        );
    }

    /**
     * What the stack says of its plugins, with an install's account where one is given.
     *
     * @param  array<mixed>|null    $install
     * @return array<string, mixed>
     */
    public static function theAnswer(?array $install, string $agreement = ''): array
    {
        $data = [
            'installed' => [self::onTheWire()],
            'rehearsed' => false,
            'sources' => [['plugin' => 'tdarr', 'from' => 'tdarr', 'standing' => ['standing' => 'unreachable', 'why' => 'The catalogue did not answer']]],
            'nonconforming' => [['plugin' => 'tdarr', 'capability' => 'transcoding', 'operation' => 'queue', 'why' => 'It answered with a field its contract does not have', 'at' => 1_791_579_600]],
        ];

        if ($install !== null) {
            $data['install'] = $install;
            $data['agreement'] = $agreement;
            $data['sources'] = [];
            $data['nonconforming'] = [];
        }

        return ['api_version' => 1, 'kind' => 'plugins', 'data' => $data];
    }

    /**
     * The account of installing Tdarr, before anything is written.
     *
     * @return array<string, mixed>
     */
    public static function aReadingOnTheWire(): array
    {
        return [
            'would' => self::onTheWire(),
            'recorded' => false,
            'changes' => [['path' => '/srv/lemonfiber/plugins/tdarr/plugin.toml', 'puts' => 'document', 'placeholders' => []]],
            'proofs' => [['proof' => 'answers', 'establishes' => 'It answers on its port', 'asks' => 'GET /api/status', 'why' => 'A service that does not answer is not running', 'of' => 'tdarr']],
            'contests' => [['capability' => 'transcode', 'by' => 'sonarr', 'claimants' => ['tdarr', 'unmanic'], 'candidates' => [['service' => 'tdarr', 'called' => 'Tdarr'], ['service' => 'unmanic', 'called' => 'Unmanic']], 'now' => ['service' => 'unmanic', 'called' => 'Unmanic'], 'goes_on' => false]],
            'standing_by' => [['capability' => 'media-info', 'filler' => ['service' => 'mediainfo', 'called' => 'MediaInfo'], 'candidate' => ['service' => 'tdarr', 'called' => 'Tdarr'], 'running' => false]],
            'overrides' => [['setting' => 'sonarr.rename', 'why' => 'Tdarr renames what it transcodes']],
            'asks' => [['by' => 'tdarr', 'origin' => ['origin' => 'plugin', 'named' => 'tdarr'], 'reaches' => ['how' => 'asked', 'capability' => 'media-server', 'services' => ['jellyfin'], 'settled' => ['settled' => 'outright'], 'origins' => ['jellyfin' => ['origin' => 'bundled']]]]],
            'recipes_ran' => [],
            'taking' => [],
            'granting' => [],
            'sharing' => [],
            'waiting' => [],
            'restarts' => [],
        ];
    }

    /**
     * The reading, with one service taking the egress guard's shape.
     *
     * @return array<string, mixed>
     */
    public static function aGuardedReadingOnTheWire(): array
    {
        return [
            ...self::aReadingOnTheWire(),
            'taking' => [['service' => 'gluetun', 'shape' => 'egress-guard', 'grants' => ['NET_ADMIN'], 'devices' => ['/dev/net/tun'], 'grouped' => false, 'approval' => self::SHAPE_APPROVAL]],
        ];
    }

    /**
     * The reading, asking to hand Tdarr Plex's token for scanning the library.
     *
     * @return array<string, mixed>
     */
    public static function aGrantingReadingOnTheWire(): array
    {
        return [
            ...self::aReadingOnTheWire(),
            'granting' => [['credential' => 'plex.token', 'owner' => 'service', 'of' => 'plex', 'for' => 'library-scan', 'asks' => 'tdarr-node', 'approval' => self::GRANT_APPROVAL]],
            'ended' => self::theGrantsEndedOnTheWire(),
        ];
    }

    /**
     * The grant of Jellyfin's key to Tdarr, ended, as an act's answer carries it.
     *
     * @return list<array<string, mixed>>
     */
    public static function theGrantsEndedOnTheWire(): array
    {
        return [['grant' => ['plugin' => 'tdarr', 'credential' => 'jellyfin.key', 'owner' => 'service', 'of' => 'jellyfin', 'for' => 'library-scan', 'state' => 'granted'], 'held' => true, 'rotate' => self::ROTATE]];
    }

    /**
     * The account after the yes, where its proof did not hold and the install went back.
     *
     * @return array<string, mixed>
     */
    public static function putBackOnTheWire(): array
    {
        $proofs = [['proof' => 'answers', 'establishes' => 'It answers on its port', 'asks' => 'GET /api/status', 'why' => 'A service that does not answer is not running', 'of' => 'tdarr', 'came_to' => ['outcome' => 'failed', 'faults' => ['It answered 502']]]];

        return [
            ...self::aReadingOnTheWire(),
            'proofs' => $proofs,
            'against' => 'service',
            'reversed' => [
                'rehearsed' => false,
                'reversed' => [['target' => 'tdarr', 'action' => ['does' => 'delete', 'path' => '/srv/lemonfiber/plugins/tdarr/plugin.toml']]],
                'left' => [['target' => 'tdarr-data', 'because' => 'The volume was in use']],
            ],
        ];
    }

    /**
     * The account after the yes, where everything held.
     *
     * @return array<string, mixed>
     */
    public static function installedOnTheWire(): array
    {
        return [
            ...self::aReadingOnTheWire(),
            'recorded' => true,
            'proofs' => [['proof' => 'answers', 'establishes' => 'It answers on its port', 'asks' => 'GET /api/status', 'why' => 'A service that does not answer is not running', 'of' => 'tdarr', 'came_to' => ['outcome' => 'passed']]],
            'against' => 'service',
            'verified' => ['broke' => [], 'unsettled' => []],
        ];
    }

    /**
     * What the stack says of its plugins, with an update's or a removal's account.
     *
     * @param  array<mixed>         $account
     * @return array<string, mixed>
     */
    public static function theAnswerAbout(string $which, array $account): array
    {
        $answer = self::theAnswer(null);
        $data = $answer['data'];
        $data = is_array($data) ? $data : [];
        $data[$which] = $account;
        $data['agreement'] = self::AGREEMENT;
        $data['sources'] = [];

        return [...$answer, 'data' => $data];
    }

    /**
     * What putting the installed version back would come to, or came to.
     *
     * @return array<string, mixed>
     */
    public static function wentBackOnTheWire(bool $rehearsed): array
    {
        return [
            'rehearsed' => $rehearsed,
            'reversed' => [['target' => 'tdarr', 'action' => ['does' => 'delete', 'path' => '/srv/lemonfiber/plugins/tdarr/plugin.toml']]],
            'left' => [['target' => '/srv/lemonfiber/config/tdarr', 'because' => 'What the service wrote stays for the new version']],
        ];
    }

    /**
     * Updating Tdarr from 2.1.0 to 2.2.0, before anything is written.
     *
     * @return array<string, mixed>
     */
    public static function anUpdateReadingOnTheWire(): array
    {
        return [
            'plugin' => 'tdarr',
            'from' => '2.1.0',
            'to' => '2.2.0',
            'interrupts' => ['tdarr'],
            'reshipped' => [],
            'install' => self::aReadingOnTheWire(),
            'went_back' => self::wentBackOnTheWire(rehearsed: true),
        ];
    }

    /**
     * The update after the yes, where the new version did not hold and 2.1.0 went back.
     *
     * @return array<string, mixed>
     */
    public static function anUpdateNotHeldOnTheWire(): array
    {
        return [
            ...self::anUpdateReadingOnTheWire(),
            'install' => self::putBackOnTheWire(),
            'went_back' => self::wentBackOnTheWire(rehearsed: false),
            'stopped' => 'The container would not start',
            'restored' => ['version' => '2.1.0', 'placed' => true, 'running' => false],
        ];
    }

    /**
     * Removing Tdarr, before anything is taken.
     *
     * @return array<string, mixed>
     */
    public static function aRemovalReadingOnTheWire(): array
    {
        return [
            'plugin' => 'tdarr',
            'interrupts' => ['tdarr'],
            'leaves' => [['capability' => 'transcode', 'filled_by' => 'tdarr']],
            'removed' => false,
            'went_back' => self::wentBackOnTheWire(rehearsed: true),
        ];
    }

    /**
     * The removal after the yes, where the files went back and the record was not written.
     *
     * @return array<string, mixed>
     */
    public static function aPartialRemovalOnTheWire(): array
    {
        return [...self::aRemovalReadingOnTheWire(), 'went_back' => self::wentBackOnTheWire(rehearsed: false)];
    }

    /**
     * The removal after the yes: out of the record, with what the service wrote left on the machine.
     *
     * @return array<string, mixed>
     */
    public static function aRemovalOnTheWire(): array
    {
        return [...self::aRemovalReadingOnTheWire(), 'removed' => true, 'went_back' => self::wentBackOnTheWire(rehearsed: false)];
    }

    /**
     * Proving Tdarr again: before its adapters are asked, after a pass, or after a proof that did not hold.
     *
     * @return array<string, mixed>
     */
    public static function aProofOnTheWire(bool $asked = false, bool $cleared = false): array
    {
        $proof = ['proof' => 'answers', 'establishes' => 'It answers on its port', 'asks' => 'GET /api/status', 'why' => 'A service that does not answer is not running', 'of' => 'tdarr'];

        return [
            'plugin' => 'tdarr',
            'proofs' => [$asked ? [...$proof, 'came_to' => $cleared ? ['outcome' => 'passed'] : ['outcome' => 'failed', 'faults' => ['It answered with a field its contract does not have']]] : $proof],
            'kept' => $cleared ? [] : [['plugin' => 'tdarr', 'capability' => 'transcoding', 'operation' => 'queue', 'why' => 'It answered with a field its contract does not have', 'at' => 1_791_835_200]],
            'asked' => $asked,
            'cleared' => $cleared,
        ];
    }

    /** Proving Tdarr again, as this app holds it. */
    public static function theProof(bool $asked = false, bool $cleared = false, ?string $agreement = null): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            $agreement ?? ($asked ? '' : self::AGREEMENT),
            APluginReproof::reported(
                'tdarr',
                TheProofs::these(self::proof(match (true) {
                    ! $asked => WhatAProofCameTo::notAsked(),
                    $cleared => WhatAProofCameTo::passed(),
                    default => WhatAProofCameTo::failed(PluginLines::under('faults', 'It answered with a field its contract does not have')),
                })),
                $cleared ? TheAnswersOutOfContract::these() : TheAnswersOutOfContract::these(AnAnswerOutOfContract::of('tdarr', 'transcoding', 'queue', 'It answered with a field its contract does not have')),
                asked: $asked,
                cleared: $cleared,
            ),
        );
    }

    /** The update's reading, as this app holds it. */
    public static function theUpdateReading(string $agreement = self::AGREEMENT): ThePlugins
    {
        return self::anUpdateReadingOf(self::held(), $agreement);
    }

    /** An update's reading that would install the plugin given, as this app holds it. */
    public static function anUpdateReadingOf(APlugin $would, string $agreement = self::AGREEMENT): ThePlugins
    {
        return self::anUpdate(self::theReadingInstall($would), self::wentBack(WhetherItWasRehearsed::Rehearsed), '', WhatPuttingTheOldVersionBackCameTo::notNeeded(), $agreement);
    }

    /** The update that did not hold, as this app holds it. */
    public static function theUpdateNotHeld(): ThePlugins
    {
        return self::anUpdate(
            self::thePutBackInstall(),
            self::wentBack(WhetherItWasRehearsed::CarriedOut),
            'The container would not start',
            WhatPuttingTheOldVersionBackCameTo::of('2.1.0', placed: true, running: false),
        );
    }

    /** The removal's reading, as this app holds it. */
    public static function theRemovalReading(string $agreement = self::AGREEMENT): ThePlugins
    {
        return self::aRemoval(self::wentBack(WhetherItWasRehearsed::Rehearsed), removed: false, agreement: $agreement);
    }

    /** The removal that went only part of the way, as this app holds it. */
    public static function thePartialRemoval(): ThePlugins
    {
        return self::aRemoval(self::wentBack(WhetherItWasRehearsed::CarriedOut), removed: false);
    }

    /** The removal, recorded, with what the service wrote left on the machine, as this app holds it. */
    public static function theRemoval(): ThePlugins
    {
        return self::aRemoval(self::wentBack(WhetherItWasRehearsed::CarriedOut), removed: true);
    }

    /** What is installed, as this app holds the listing. */
    public static function theListing(): ThePlugins
    {
        return ThePlugins::listed(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(ASourceAsked::of('tdarr', HowItsSourceStands::unreachable('The catalogue did not answer'))),
            TheAnswersOutOfContract::these(AnAnswerOutOfContract::of('tdarr', 'transcoding', 'queue', 'It answered with a field its contract does not have')),
        );
    }

    /** The reading, as this app holds it. */
    public static function theReading(string $agreement = self::AGREEMENT): ThePlugins
    {
        return self::aReadingOf(self::held(), $agreement);
    }

    /** A reading that would install the plugin given, as this app holds it. */
    public static function aReadingOf(APlugin $would, string $agreement = self::AGREEMENT): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            $agreement,
            self::theReadingInstall($would),
        );
    }

    /** The reading asking to hand Tdarr Plex's token, standing as that says, as this app holds it. */
    public static function theGrantingReading(WhetherAGrantCrosses $standing = WhetherAGrantCrosses::Granted): ThePlugins
    {
        return ThePlugins::about(TheInstalledPlugins::these(self::held()), ThePluginSources::these(), self::AGREEMENT, self::theGrantingInstall($standing));
    }

    /** The reading of an update whose new version asks to hand Tdarr Plex's token, standing as that says, as this app holds it. */
    public static function theGrantingUpdateReading(WhetherAGrantCrosses $standing = WhetherAGrantCrosses::Granted): ThePlugins
    {
        return self::anUpdate(self::theGrantingInstall($standing), self::wentBack(WhetherItWasRehearsed::Rehearsed), '', WhatPuttingTheOldVersionBackCameTo::notNeeded());
    }

    /**
     * The reading, with Tdarr's adapter writing Tdarr's own files.
     *
     * @return array<string, mixed>
     */
    public static function aSharingReadingOnTheWire(): array
    {
        return [
            ...self::aReadingOnTheWire(),
            'sharing' => [['adapter' => 'tdarr-adapter', 'upstream' => 'tdarr', 'at' => '/upstream']],
        ];
    }

    /** The reading with Tdarr's adapter writing Tdarr's own files, as this app holds it. */
    public static function theSharingReading(): ThePlugins
    {
        return ThePlugins::about(TheInstalledPlugins::these(self::held()), ThePluginSources::these(), self::AGREEMENT, self::theSharingInstall());
    }

    /** The update's reading, its new version's adapter writing Tdarr's own files, as this app holds it. */
    public static function theSharingUpdateReading(): ThePlugins
    {
        return self::anUpdate(self::theSharingInstall(), self::wentBack(WhetherItWasRehearsed::Rehearsed), '', WhatPuttingTheOldVersionBackCameTo::notNeeded());
    }

    /** The reading whose starting file names a secret, its service joining its devices' group, as this app holds it. */
    public static function theStartingFileReading(): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            self::AGREEMENT,
            APluginInstall::reported(
                self::held(),
                recorded: false,
                changing: WhatAnInstallChanges::these(
                    ThePluginChanges::these(APluginChange::at('/srv/lemonfiber/config.xml', WhatAChangePuts::Starting)->naming(ThePlaceholders::these(APlaceholder::naming('api_key', APlaceholderForm::Pbkdf2)))),
                    self::contests(),
                    self::overrides(),
                    TheShapesTaken::these(AShapeTaken::by('tdarr', APrivilegedShape::Render, PluginLines::none(), PluginLines::under('devices', '/dev/dri'), 'render@tdarr')->joiningTheDevicesGroup()),
                    TheGrantsAsked::these(),
                    TheUpstreamsWritten::these(),
                    TheServicesWaiting::none(),
                )->leavingFilled(self::stillFilled()),
                proofs: TheProofs::these(self::proof(WhatAProofCameTo::notAsked())),
                checks: WhatTheChecksMade::notAsked(),
            ),
        );
    }

    /** The update's reading, naming a starting file whose placeholder, of that form, the new version changes, as this app holds it. */
    public static function theReshippedUpdateReading(APlaceholderForm $form = APlaceholderForm::Plain): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            self::AGREEMENT,
            AnUpdate::reported('tdarr', TheVersionsItMovesBetween::of('2.1.0', '2.2.0'), PluginLines::under('interrupts', 'tdarr'), self::theSharingInstall(), self::wentBack(WhetherItWasRehearsed::Rehearsed), '', WhatPuttingTheOldVersionBackCameTo::notNeeded())
                ->reshipping(TheFilesReshipped::these(AFileReshipped::at(
                    '/srv/lemonfiber/config.xml',
                    ThePlaceholders::these(APlaceholder::naming('api_key', $form)),
                    ThePlaceholders::these(),
                ))),
        );
    }

    /** An install's reading that stops and starts these running services again, none of them its own. */
    public static function aReadingRestarting(string ...$services): ThePlugins
    {
        return ThePlugins::about(TheInstalledPlugins::these(self::held()), ThePluginSources::these(), self::AGREEMENT, self::anInstallRestarting(...$services));
    }

    /** An update's reading that stops its own service and starts these running services again beside it. */
    public static function anUpdateReadingRestarting(string ...$services): ThePlugins
    {
        return self::anUpdate(self::anInstallRestarting(...$services), self::wentBack(WhetherItWasRehearsed::Rehearsed), '', WhatPuttingTheOldVersionBackCameTo::notNeeded());
    }

    /** The reading with one service taking the egress guard's shape, as this app holds it. */
    public static function theGuardedReading(): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            self::AGREEMENT,
            self::theGuardedInstall(),
        );
    }

    /** The install with one service taking the egress guard's shape, as a reading. */
    public static function theGuardedInstall(): APluginInstall
    {
        return APluginInstall::reported(
            self::held(),
            recorded: false,
            changing: WhatAnInstallChanges::these(self::changes(), self::contests(), self::overrides(), self::theGuard(), TheGrantsAsked::these(), TheUpstreamsWritten::these(), TheServicesWaiting::none())->leavingFilled(self::stillFilled()),
            proofs: TheProofs::these(self::proof(WhatAProofCameTo::notAsked())),
            checks: WhatTheChecksMade::notAsked(),
        );
    }

    /** The one service taking the egress guard's shape, as this app holds it. */
    public static function theGuard(): TheShapesTaken
    {
        return TheShapesTaken::these(AShapeTaken::by(
            'gluetun',
            APrivilegedShape::EgressGuard,
            PluginLines::under('grants', 'NET_ADMIN'),
            PluginLines::under('devices', '/dev/net/tun'),
            self::SHAPE_APPROVAL,
        ));
    }

    /** The install that went back, as this app holds it. */
    public static function thePutBack(): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            self::AGREEMENT,
            self::thePutBackInstall(),
        );
    }

    /**
     * The reading, with Tdarr held back until it is given a setting with choices and a secret.
     *
     * @return array<string, mixed>
     */
    public static function aWaitingReadingOnTheWire(): array
    {
        return [
            ...self::aReadingOnTheWire(),
            'waiting' => [['service' => 'tdarr', 'wants' => [['kind' => 'setting', 'setting' => 'tdarr.gpu', 'choices' => ['nvidia', 'none']], ['kind' => 'secret', 'secret' => 'tdarr.key']]]],
        ];
    }

    /** The reading with Tdarr held back, as this app holds it: by default until it is given a setting with choices and a secret. */
    public static function theWaitingReading(?TheServicesWaiting $waiting = null): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            self::AGREEMENT,
            APluginInstall::reported(
                self::held(),
                recorded: false,
                changing: WhatAnInstallChanges::these(self::changes(), self::contests(), self::overrides(), TheShapesTaken::these(), TheGrantsAsked::these(), TheUpstreamsWritten::these(), $waiting ?? self::tdarrWaiting())->leavingFilled(self::stillFilled()),
                proofs: TheProofs::these(self::proof(WhatAProofCameTo::notAsked())),
                checks: WhatTheChecksMade::notAsked(),
            ),
        );
    }

    /** Tdarr, held back until it is given a setting with choices and a secret. */
    public static function tdarrWaiting(): TheServicesWaiting
    {
        return TheServicesWaiting::these(AServiceWaiting::for(ServiceId::called('tdarr'), WhatAServiceWaitsFor::aSetting('tdarr.gpu', 'nvidia', 'none'), WhatAServiceWaitsFor::aSecret('tdarr.key')));
    }

    /**
     * The account after the yes, where everything held and the egress guard restarted to take up its credential.
     *
     * @return array<string, mixed>
     */
    public static function securedOnTheWire(): array
    {
        return [...self::installedOnTheWire(), 'secured' => ' gluetun, restarted to take it up '];
    }

    /** The install that held, its egress guard restarted to take up its credential, as this app holds it. */
    public static function theSecuredInstall(): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            self::AGREEMENT,
            APluginInstall::reported(
                self::held(),
                recorded: true,
                changing: WhatAnInstallChanges::these(self::changes(), self::contests(), self::overrides(), TheShapesTaken::these(), TheGrantsAsked::these(), TheUpstreamsWritten::these(), TheServicesWaiting::none())->leavingFilled(self::stillFilled()),
                proofs: TheProofs::these(self::proof(WhatAProofCameTo::passed())),
                checks: WhatTheChecksMade::of(PluginLines::none(), PluginLines::none()),
                secured: 'gluetun, restarted to take it up',
            ),
        );
    }

    /** The install that held, as this app holds it. */
    public static function theInstall(): ThePlugins
    {
        return self::theInstallOf(self::held());
    }

    /** The install that held, settling the plugin given, as this app holds it. */
    public static function theInstallOf(APlugin $would): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            self::AGREEMENT,
            self::theHeldInstall($would),
        );
    }

    /** The update that held, its new version settling the plugin given, as this app holds it. */
    public static function theUpdateOf(APlugin $would): ThePlugins
    {
        return self::anUpdate(self::theHeldInstall($would), self::wentBack(WhetherItWasRehearsed::CarriedOut), '', WhatPuttingTheOldVersionBackCameTo::notNeeded());
    }

    /** The removal read, ending the grant Tdarr held, as this app holds it. */
    public static function theRemovalReadingThatEndsAGrant(): ThePlugins
    {
        return self::aRemoval(self::wentBack(WhetherItWasRehearsed::Rehearsed), removed: false, ended: self::theGrantsEnded());
    }

    /** Tdarr installed, with Plex's token declined at its install and waiting for a grant. */
    public static function theListingWithAGrantDeclined(): ThePlugins
    {
        return ThePlugins::listed(
            TheInstalledPlugins::these(self::held()->holding(TheCredentialGrants::of(
                ACredentialGrant::of(APluginId::called('tdarr'), 'plex.token', ServiceId::called('plex'), 'library-scan', AMomentAsWritten::inSeconds(''))
                    ->askedBy(ServiceId::called('tdarr-node'))
                    ->standing(WhetherAGrantCrosses::Waiting),
            ))),
            ThePluginSources::these(),
            TheAnswersOutOfContract::these(),
        );
    }

    /** The grant of Jellyfin's key to Tdarr, ended, which Tdarr may still hold. */
    public static function theGrantsEnded(): TheGrantsEnded
    {
        return TheGrantsEnded::these(AGrantEnded::of(
            ACredentialGrant::of(APluginId::called('tdarr'), 'jellyfin.key', ServiceId::called('jellyfin'), 'library-scan', AMomentAsWritten::inSeconds('')),
            WhatAnEndLeaves::said(held: true, rotate: self::ROTATE),
        ));
    }

    /** The install with Tdarr's adapter writing Tdarr's own files, as a reading. */
    private static function anInstallRestarting(string ...$services): APluginInstall
    {
        return APluginInstall::reported(
            self::held(),
            recorded: false,
            changing: WhatAnInstallChanges::these(self::changes(), self::contests(), self::overrides(), TheShapesTaken::these(), TheGrantsAsked::these(), TheUpstreamsWritten::these(), TheServicesWaiting::none())->leavingFilled(self::stillFilled())->restarting(PluginLines::under('restarts', ...$services)),
            proofs: TheProofs::these(self::proof(WhatAProofCameTo::notAsked())),
            checks: WhatTheChecksMade::notAsked(),
        );
    }

    private static function theSharingInstall(): APluginInstall
    {
        return APluginInstall::reported(
            self::held(),
            recorded: false,
            changing: WhatAnInstallChanges::these(self::changes(), self::contests(), self::overrides(), TheShapesTaken::these(), TheGrantsAsked::these(), TheUpstreamsWritten::these(AnAdapterWritingItsUpstream::by('tdarr-adapter', 'tdarr', '/upstream')), TheServicesWaiting::none())->leavingFilled(self::stillFilled()),
            proofs: TheProofs::these(self::proof(WhatAProofCameTo::notAsked())),
            checks: WhatTheChecksMade::notAsked(),
        );
    }

    /** The install read, asking to hand Tdarr Plex's token, standing as that says. */
    private static function theGrantingInstall(WhetherAGrantCrosses $standing): APluginInstall
    {
        return APluginInstall::reported(
            self::held(),
            recorded: false,
            changing: WhatAnInstallChanges::these(self::changes(), self::contests(), self::overrides(), TheShapesTaken::these(), TheGrantsAsked::these(
                AGrantAsked::of(ACredentialGrant::of(APluginId::called('tdarr'), 'plex.token', ServiceId::called('plex'), 'library-scan', AMomentAsWritten::inSeconds(''))->askedBy(ServiceId::called('tdarr-node'))->standing($standing), self::GRANT_APPROVAL),
            ), TheUpstreamsWritten::these(), TheServicesWaiting::none())->leavingFilled(self::stillFilled())->ending(self::theGrantsEnded()),
            proofs: TheProofs::these(self::proof(WhatAProofCameTo::notAsked())),
            checks: WhatTheChecksMade::notAsked(),
        );
    }

    private static function anUpdate(APluginInstall $install, ARunPutBack $wentBack, string $stopped, WhatPuttingTheOldVersionBackCameTo $restored, string $agreement = self::AGREEMENT): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            $agreement,
            AnUpdate::reported('tdarr', TheVersionsItMovesBetween::of('2.1.0', '2.2.0'), PluginLines::under('interrupts', 'tdarr'), $install, $wentBack, $stopped, $restored),
        );
    }

    private static function aRemoval(ARunPutBack $wentBack, bool $removed, string $agreement = self::AGREEMENT, ?TheGrantsEnded $ended = null): ThePlugins
    {
        return ThePlugins::about(
            TheInstalledPlugins::these(self::held()),
            ThePluginSources::these(),
            $agreement,
            APluginRemoval::reported(
                'tdarr',
                PluginLines::under('interrupts', 'tdarr'),
                TheCapabilitiesLeftUnfilled::these(ACapabilityLeftUnfilled::of('transcode', 'tdarr')),
                removed: $removed,
                wentBack: $wentBack,
                ended: $ended ?? TheGrantsEnded::these(),
            ),
        );
    }

    private static function wentBack(WhetherItWasRehearsed $rehearsed): ARunPutBack
    {
        return ARunPutBack::reported(
            $rehearsed,
            WhatWentBack::these(AChangePutBack::against('tdarr', WhatGoingBackDoes::Delete)),
            ChangesAndWhy::these(AChangeAndWhy::said('/srv/lemonfiber/config/tdarr', 'What the service wrote stays for the new version')),
            ChangesAndWhy::these(),
        );
    }

    private static function theHeldInstall(APlugin $would): APluginInstall
    {
        return APluginInstall::reported(
            $would,
            recorded: true,
            changing: WhatAnInstallChanges::these(self::changes(), self::contests(), self::overrides(), TheShapesTaken::these(), TheGrantsAsked::these(), TheUpstreamsWritten::these(), TheServicesWaiting::none())->leavingFilled(self::stillFilled()),
            proofs: TheProofs::these(self::proof(WhatAProofCameTo::passed())),
            checks: WhatTheChecksMade::of(PluginLines::none(), PluginLines::none()),
        );
    }

    private static function theReadingInstall(APlugin $would): APluginInstall
    {
        return APluginInstall::reported(
            $would,
            recorded: false,
            changing: WhatAnInstallChanges::these(self::changes(), self::contests(), self::overrides(), TheShapesTaken::these(), TheGrantsAsked::these(), TheUpstreamsWritten::these(), TheServicesWaiting::none())->leavingFilled(self::stillFilled()),
            proofs: TheProofs::these(self::proof(WhatAProofCameTo::notAsked())),
            checks: WhatTheChecksMade::notAsked(),
        );
    }

    private static function thePutBackInstall(): APluginInstall
    {
        return APluginInstall::putBack(
            self::held(),
            WhatAnInstallChanges::these(self::changes(), self::contests(), self::overrides(), TheShapesTaken::these(), TheGrantsAsked::these(), TheUpstreamsWritten::these(), TheServicesWaiting::none())->leavingFilled(self::stillFilled()),
            TheProofs::these(self::proof(WhatAProofCameTo::failed(PluginLines::under('faults', 'It answered 502')))),
            WhatTheChecksMade::notAsked(),
            ARunPutBack::reported(
                WhetherItWasRehearsed::CarriedOut,
                WhatWentBack::these(AChangePutBack::against('tdarr', WhatGoingBackDoes::Delete)),
                ChangesAndWhy::these(AChangeAndWhy::said('tdarr-data', 'The volume was in use')),
                ChangesAndWhy::these(),
            ),
        );
    }

    private static function changes(): ThePluginChanges
    {
        return ThePluginChanges::these(APluginChange::at('/srv/lemonfiber/plugins/tdarr/plugin.toml', WhatAChangePuts::Document));
    }

    private static function proof(WhatAProofCameTo $cameTo): AProof
    {
        return AProof::of('answers', 'It answers on its port', 'GET /api/status', 'A service that does not answer is not running', $cameTo);
    }

    private static function contests(): TheContestsLeft
    {
        return TheContestsLeft::these(ACapabilityLeftContested::filledUntilThen('transcode', 'sonarr', PluginLines::under('claimants', 'tdarr', 'unmanic'), 'Unmanic', goesOn: false));
    }

    private static function stillFilled(): TheCapabilitiesStillFilled
    {
        return TheCapabilitiesStillFilled::these(ACapabilityStillFilled::by(Capability::called('media-info'), 'MediaInfo', 'Tdarr', WhetherAFillerRuns::DoesNotRun));
    }

    private static function overrides(): TheSettingsItOverrides
    {
        return TheSettingsItOverrides::these(ASettingItOverrides::of('sonarr.rename', 'Tdarr renames what it transcodes'));
    }
}
