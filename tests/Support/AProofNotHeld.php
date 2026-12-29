<?php

declare(strict_types=1);

namespace Tests\Support;

use LogicException;
use Modules\Kernel\Api\APartInFront;
use Modules\Kernel\Api\AServiceLeftRunning;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheConnections;
use Modules\Kernel\Api\ThePartsInFront;
use Modules\Kernel\Api\TheProofs;
use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\WhatClaimingCameTo;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;

/**
 * Each way a service an act started did not come out as it should, one at a time.
 */
final readonly class AProofNotHeld
{
    /** Its proofs could not be asked. */
    public static function unasked(): WhatTheProofsOwedCameTo
    {
        return WhatTheProofsOwedCameTo::said(TheProofs::these(), Services::none(), TheServicesLeftRunning::these(), 'the engine did not answer');
    }

    /** It was stopped again. */
    public static function stopped(): WhatTheProofsOwedCameTo
    {
        return WhatTheProofsOwedCameTo::said(TheProofs::these(), Services::these(ServiceId::called('sonarr')), TheServicesLeftRunning::these(), '');
    }

    /** It was to be stopped again and still runs. */
    public static function leftRunning(): WhatTheProofsOwedCameTo
    {
        return WhatTheProofsOwedCameTo::said(TheProofs::these(), Services::none(), TheServicesLeftRunning::these(AServiceLeftRunning::said(ServiceId::called('sonarr'), 'the engine did not answer the stop')), '');
    }

    /** The part in front of it could not be claimed. */
    public static function unclaimed(): WhatTheProofsOwedCameTo
    {
        return WhatTheProofsOwedCameTo::nothing()->claiming(WhatClaimingCameTo::said(TheConnections::these(), ThePartsInFront::these(APartInFront::said(ServiceId::called('sonarr'), 'arr', 'the engine did not answer')), ThePartsInFront::these()));
    }

    /** The one of these ways a case names. */
    public static function named(string $how): WhatTheProofsOwedCameTo
    {
        return match ($how) {
            'unasked' => self::unasked(),
            'stopped' => self::stopped(),
            'left running' => self::leftRunning(),
            'unclaimed' => self::unclaimed(),
            default => throw new LogicException($how),
        };
    }

    /**
     * Every one of these ways, as a case names it.
     *
     * @return list<string>
     */
    public static function everyWay(): array
    {
        return ['unasked', 'stopped', 'left running', 'unclaimed'];
    }
}
