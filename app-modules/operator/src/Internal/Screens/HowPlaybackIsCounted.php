<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\CountingPlayback;
use Modules\Kernel\Api\HearingTheJobs;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\ThePlaybackCounted;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Operator\Internal\AwaitsAnOutcome;
use Modules\Operator\Internal\CountsWhatIsPlayed;
use Modules\Operator\Internal\NamesTheWordsItDraws;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\Presenters\HowPlaybackCountingReads;
use Modules\Operator\Internal\ViewModels\PlaybackCountingAsShown;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Counting what is played: where it stands, its proof, the backfill, how long it is kept and each day's totals, with the backfill and the proof offered, to the operator alone.
 *
 * It names no member and no title: the stack answers none here, and what one member watched is theirs alone.
 */
#[Lazy]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class HowPlaybackIsCounted extends NativeComponent implements AwaitsAnOutcome
{
    use WritesItsTaps;
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use DrawsItsTemplate;
    use NamesTheWordsItDraws;
    use CountsWhatIsPlayed, FindsItsWayAround {
        CountsWhatIsPlayed::letGoOfWhatElseItHears insteadof FindsItsWayAround;
    }

    public const string TEMPLATE = 'operator::how-playback-is-counted';

    /** Counting what is played, once the frame has asked or a backfill or a proof has answered. */
    public ?PlaybackCountingAsShown $answered = null;

    public function __construct(
        private readonly CountingPlayback $counting,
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

    /** Counting what is played, asked once. */
    public function answer(): PlaybackCountingAsShown
    {
        if (! $this->answered instanceof PlaybackCountingAsShown) {
            $stack = $this->stack();
            $this->answered = $this->storage->resume($stack->id())->either(
                held: fn(Session $session): PlaybackCountingAsShown => $this->counting->counted($stack, $session)->either(
                    said: fn(ThePlaybackCounted $counted): PlaybackCountingAsShown => new HowPlaybackCountingReads()->these($counted, $this->clock->now()),
                    met: $this->lettingGoIfRefused($stack, $session, new HowPlaybackCountingReads()->met(...)),
                ),
                notHeld: static fn(): PlaybackCountingAsShown => new HowPlaybackCountingReads()->signedOut(),
            );
        }

        return $this->answered;
    }
}
