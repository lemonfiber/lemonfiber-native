<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Connection\Api\SayingTheAppIsInUse;
use Modules\Connection\Api\TheGrantForThisDevice;
use Modules\Connection\Internal\InUseKept;
use Modules\Kernel\Api\AGrant;
use Modules\Kernel\Api\Capture;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\HowSayingItIsInUseWent;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\KeepingTheGrant;
use Modules\Kernel\Api\SayingItIsInUse;
use Modules\Kernel\Api\Sealed;
use Modules\Kernel\Api\SecureStorage;

use function str_repeat;

use Tests\Support\Fakes\ACaptureInMemory;
use Tests\Support\Fakes\ADeviceWithAnId;
use Tests\Support\Fakes\AHouseThatHearsItIsInUse;
use Tests\Support\Fakes\AKeychainInMemory;
use Tests\Support\Fakes\ASealInMemory;
use Tests\Support\Fakes\AStackThatGrants;
use Tests\Support\Fakes\FrozenClock;
use Tests\Support\Fakes\GrantsKeptInMemory;
use Tests\Support\Fakes\InUseKeptInMemory;

/**
 * A member's app saying it is in use, made as the container makes it, over fakes a test may hand it.
 *
 * Whatever a test does not hand it is a phone in front that holds no session,
 * a house that renews every grant until long after any run, and stores that
 * kept nothing.
 */
final readonly class AnAppSayingItIsInUse
{
    /** The moment a house that was handed no answer renews every grant until. */
    public const int RENEWED_UNTIL = 1_800_000_000;

    /** The device these tests play on. */
    public const string THIS_DEVICE = 'this-device';

    public static function over(
        ?Capture $capture = null,
        ?SecureStorage $storage = null,
        ?SayingItIsInUse $house = null,
        ?KeepingTheGrant $grants = null,
        ?Sealed $seal = null,
        ?InUseKept $kept = null,
        ?Clock $clock = null,
    ): SayingTheAppIsInUse {
        $clock ??= FrozenClock::at(Instant::atEpochSeconds(AroundThePhone::NOW));

        return new SayingTheAppIsInUse(
            $capture ?? ACaptureInMemory::inFront(),
            $storage ?? AKeychainInMemory::working(),
            $house ?? AHouseThatHearsItIsInUse::answering(HowSayingItIsInUseWent::renewed(Instant::atEpochSeconds(self::RENEWED_UNTIL))),
            new TheGrantForThisDevice(
                AStackThatGrants::granting(AGrant::of(str_repeat('0', 32), Instant::atEpochSeconds(self::RENEWED_UNTIL))),
                $grants ?? GrantsKeptInMemory::working(),
                ADeviceWithAnId::named(self::THIS_DEVICE),
                $clock,
            ),
            $seal ?? ASealInMemory::working(),
            $kept ?? InUseKeptInMemory::empty(),
            $clock,
        );
    }
}
