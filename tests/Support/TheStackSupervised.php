<?php

declare(strict_types=1);

namespace Tests\Support;

use function json_encode;

use Modules\Kernel\Api\Address;
use Modules\Kernel\Api\Daemon;
use Modules\Kernel\Api\Daemons;
use Modules\Kernel\Api\Disturbances;
use Modules\Kernel\Api\Fingerprint;
use Modules\Kernel\Api\HowAServiceRuns;
use Modules\Kernel\Api\HowMuchItMatters;
use Modules\Kernel\Api\HowTheStackIsRunning;
use Modules\Kernel\Api\Nonce;
use Modules\Kernel\Api\ServiceId;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\StackId;
use Modules\Kernel\Api\StackName;
use Modules\Kernel\Api\WhatItTakesAway;
use Modules\Kernel\Api\WhatLeansOnIt;
use Saloon\Http\Faking\MockResponse;

use function str_repeat;

use Tests\Support\Fakes\AStackThatSupervises;

/**
 * A stack whose services are supervised, as the Supervising contract asks it: the stack, the session, what it runs, and what it answers a verb with.
 *
 * Shared on purpose by the suites that hold the Supervising port to its contract.
 */
final readonly class TheStackSupervised
{
    /** The name a rehearsal gives the restart it would carry out, as the stack sends it. */
    public const string THE_RESTART_OFFERED = '9b1e4f20';

    /** The stack whose services are asked after. */
    public static function aStack(): Stack
    {
        return Stack::of(
            StackId::of(Nonce::of(str_repeat('c', Nonce::SHORTEST))),
            StackName::of('The loft'),
            Address::of('https://192.168.1.42:8443'),
            Fingerprint::of(str_repeat('d', Fingerprint::CHARACTERS)),
        );
    }

    /** The session it is asked with. */
    public static function theSession(): Session
    {
        return Session::of('a-session-not-a-secret');
    }

    /**
     * What a stack reports its verbs cost, as these suites' stacks report them.
     *
     * The same numbers the payloads put on the wire, and three different ones:
     * a reader that took the first and used it everywhere would be right about
     * a start and wrong about the other two, which is exactly what a contract
     * suite comparing the two implementations is for.
     */
    public static function whatTheVerbsCost(): Disturbances
    {
        return Disturbances::of(
            starting: WhatItTakesAway::atMost(45),
            stopping: WhatItTakesAway::atMost(20),
            restarting: WhatItTakesAway::atMost(30),
        );
    }

    /** What both implementations answer with, where they answer. */
    public static function theSameRunning(): Daemons
    {
        return Daemons::of(
            HowTheStackIsRunning::Degraded,
            self::whatTheVerbsCost(),
            Daemon::called(
                'Jellyfin',
                ServiceId::called('jellyfin'),
                HowAServiceRuns::Healthy,
                HowMuchItMatters::Core,
                WhatLeansOnIt::nothing(),
            ),
            Daemon::thatExited(
                'Sonarr',
                ServiceId::called('sonarr'),
                HowAServiceRuns::Failed,
                HowMuchItMatters::Important,
                WhatLeansOnIt::these(ServiceId::called('jellyfin')),
                137,
            ),
        );
    }

    /**
     * The payload a stack sends where it took a verb on.
     *
     * @return array<string, mixed>
     */
    public static function whatATakenVerbSends(): array
    {
        return [
            'api_version' => 1,
            'kind' => 'job',
            'data' => ['action' => 'down', 'job' => AStackThatSupervises::THE_JOB],
        ];
    }

    /** What the far end answers where it took a verb on. */
    public static function aStartedAnswer(): MockResponse
    {
        return MockResponse::make((string) json_encode(self::whatATakenVerbSends()));
    }
}
