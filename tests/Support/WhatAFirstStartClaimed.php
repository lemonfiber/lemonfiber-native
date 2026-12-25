<?php

declare(strict_types=1);

namespace Tests\Support;

use function array_map;
use function implode;
use function iterator_to_array;

use Modules\Kernel\Api\AConnection;
use Modules\Kernel\Api\APartInFront;
use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\HowAConnectionEnded;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheConnections;
use Modules\Kernel\Api\ThePartsInFront;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\WhatClaimingCameTo;
use Modules\Kernel\Api\WhatItWouldBreak;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;

use function sprintf;

/**
 * What a start or an update says beside its own report of the services it started for the first time, on the wire and as the kernel holds it.
 *
 * Sonarr's part could not be claimed and Sonarr could not be stopped again;
 * Radarr's could not be claimed and no adapter was named, and Radarr was
 * stopped again; Prowlarr's holder could not be checked; Gluetun's part was
 * claimed by a restart that left SABnzbd as it was.
 */
final readonly class WhatAFirstStartClaimed
{
    /** Why the stack could not stop Sonarr again. */
    public const string NOT_STOPPED = 'the engine did not answer the stop';
    /** What the restart that claimed Gluetun's part left as it was. */
    public const string LEFT = 'sabnzbd was left as it was';

    /**
     * The seven fields, as a stack sends them.
     *
     * @return array<string, mixed>
     */
    public static function onTheWire(): array
    {
        return [
            'claimed' => [['connection' => 'gluetun in front of qbittorrent', 'severity' => ['severity' => 'informational'], 'state' => ['state' => 'restarted', 'service' => 'qbittorrent', 'left' => self::LEFT]]],
            'unclaimed' => [
                ['service' => 'sonarr', 'adapter' => 'arr', 'why' => 'the port is held by another project'],
                ['service' => 'radarr', 'adapter' => null, 'why' => 'no adapter answers for it'],
            ],
            'unchecked' => [['service' => 'prowlarr', 'adapter' => 'arr', 'why' => 'the engine did not answer']],
            'proved' => [],
            'stopped' => ['radarr'],
            'unstopped' => [['service' => 'sonarr', 'because' => self::NOT_STOPPED]],
            'unasked' => null,
        ];
    }

    /** The same, as the kernel holds it. */
    public static function asHeld(): WhatTheProofsOwedCameTo
    {
        return WhatTheProofsOwedCameTo::said(
            TheProofs::these(),
            Services::these(ServiceId::called('radarr')),
            TheServicesLeftRunning::these(AServiceLeftRunning::said(ServiceId::called('sonarr'), self::NOT_STOPPED)),
            '',
        )->claiming(WhatClaimingCameTo::said(
            TheConnections::these(AConnection::of('gluetun in front of qbittorrent', WhatItWouldBreak::nothing(), HowAConnectionEnded::restarted(self::LEFT))),
            ThePartsInFront::these(
                APartInFront::said(ServiceId::called('sonarr'), 'arr', 'the port is held by another project'),
                APartInFront::said(ServiceId::called('radarr'), '', 'no adapter answers for it'),
            ),
            ThePartsInFront::these(APartInFront::said(ServiceId::called('prowlarr'), 'arr', 'the engine did not answer')),
        ));
    }

    /** What was read, folded to one line. */
    public static function said(WhatTheProofsOwedCameTo $came): string
    {
        $claimed = [];
        $leftRunning = [];

        foreach ($came->claims()->claimed() as $connection) {
            $claimed[] = sprintf('%s %s (%s)', $connection->connection(), $connection->ended()->state()->value, $connection->ended()->left());
        }

        foreach ($came->unstopped() as $service) {
            $leftRunning[] = sprintf('%s: %s', $service->service()->named(), $service->because());
        }

        return sprintf(
            'claimed %s | unclaimed %s | unchecked %s | stopped %s | still running %s',
            implode(', ', $claimed),
            self::parts($came->claims()->unclaimed()),
            self::parts($came->claims()->unchecked()),
            implode(', ', array_map(static fn(ServiceId $service): string => $service->named(), iterator_to_array($came->stopped(), preserve_keys: false))),
            implode(', ', $leftRunning),
        );
    }

    /** What reading {@see self::onTheWire()} comes to, folded as {@see self::said()} folds it. */
    public static function readAs(): string
    {
        return sprintf(
            'claimed gluetun in front of qbittorrent restarted (%s) | unclaimed sonarr[arr]: the port is held by another project, radarr[]: no adapter answers for it | unchecked prowlarr[arr]: the engine did not answer | stopped radarr | still running sonarr: %s',
            self::LEFT,
            self::NOT_STOPPED,
        );
    }

    /** Each part, by its service, the adapter asked and why. */
    private static function parts(ThePartsInFront $parts): string
    {
        $said = [];

        foreach ($parts as $part) {
            $said[] = sprintf('%s[%s]: %s', $part->service()->named(), $part->adapter(), $part->why());
        }

        return implode(', ', $said);
    }
}
