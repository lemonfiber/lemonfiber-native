<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\Concealed;
use Modules\Kernel\Api\GrabbingFromAnnounces;
use Modules\Kernel\Api\HearingTheJobs;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\TheAnnounces;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Operator\Internal\ActsOnTheAnnounces;
use Modules\Operator\Internal\AwaitsAnOutcome;
use Modules\Operator\Internal\NamesTheWordsItDraws;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\Presenters\HowTheAnnouncesRead;
use Modules\Operator\Internal\ViewModels\TheAnnouncesAsShown;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Announce-driven grabbing: where it stands, its proof, each channel, each filter, each match held, the lines left unparsed and each destination's credential, with reloading the filters, replaying a line and the proof offered, to the operator alone.
 */
#[Lazy]
#[Concealed]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class WhatTheAnnouncesCaught extends NativeComponent implements AwaitsAnOutcome
{
    use WritesItsTaps;
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use DrawsItsTemplate;
    use NamesTheWordsItDraws;
    use ActsOnTheAnnounces, FindsItsWayAround {
        ActsOnTheAnnounces::letGoOfWhatElseItHears insteadof FindsItsWayAround;
    }

    public const string TEMPLATE = 'operator::what-the-announces-caught';

    /** Announce-driven grabbing, once the frame has asked or a reload, a replay or a proof has answered. */
    public ?TheAnnouncesAsShown $answered = null;

    public function __construct(
        private readonly GrabbingFromAnnounces $announcing,
        private readonly SecureStorage $storage,
        private readonly Clock $clock,
        protected readonly TheWayAround $around,
        protected readonly TheAppsSettings $settings,
        protected readonly WhatItListensWith $listening,
        protected readonly HearingTheJobs $hearingTheJobs,
    ) {}

    /** Let go of the reading, so the next frame takes it again. */
    public function again(): void
    {
        $this->answered = null;
    }

    /** Announce-driven grabbing, asked once. */
    public function answer(): TheAnnouncesAsShown
    {
        if (! $this->answered instanceof TheAnnouncesAsShown) {
            $stack = $this->stack();
            $this->answered = $this->storage->resume($stack->id())->either(
                held: fn(Session $session): TheAnnouncesAsShown => $this->announcing->announces($stack, $session)->either(
                    said: fn(TheAnnounces $announces): TheAnnouncesAsShown => new HowTheAnnouncesRead()->these($announces, $this->clock->now()),
                    met: $this->lettingGoIfRefused($stack, $session, new HowTheAnnouncesRead()->met(...)),
                ),
                notHeld: static fn(): TheAnnouncesAsShown => new HowTheAnnouncesRead()->signedOut(),
            );
        }

        return $this->answered;
    }
}
