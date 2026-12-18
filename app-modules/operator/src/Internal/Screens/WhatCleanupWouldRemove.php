<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\CleaningUpTheLibrary;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\HearingTheJobs;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\TheCleanup;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Operator\Internal\AwaitsAnOutcome;
use Modules\Operator\Internal\CleansUpWhatIsIdle;
use Modules\Operator\Internal\NamesTheWordsItDraws;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\Presenters\HowCleanupReads;
use Modules\Operator\Internal\ViewModels\TheCleanupAsShown;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Library cleanup: where it stands, its proof, the plan drawn last with each title, each candidate and the evidence the stack gave for it, and what the last apply came to, with drawing a plan, confirming it and the proof offered, to the operator alone.
 *
 * The evidence is the household's playback as the stack counts it, naming nobody.
 */
#[Lazy]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class WhatCleanupWouldRemove extends NativeComponent implements AwaitsAnOutcome
{
    use WritesItsTaps;
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use DrawsItsTemplate;
    use NamesTheWordsItDraws;
    use CleansUpWhatIsIdle, FindsItsWayAround {
        CleansUpWhatIsIdle::letGoOfWhatElseItHears insteadof FindsItsWayAround;
    }

    public const string TEMPLATE = 'operator::what-cleanup-would-remove';

    /** Library cleanup, once the frame has asked or a plan, an apply or a proof has answered. */
    public ?TheCleanupAsShown $answered = null;

    public function __construct(
        private readonly CleaningUpTheLibrary $cleaning,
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

    /** Library cleanup, asked once. */
    public function answer(): TheCleanupAsShown
    {
        if (! $this->answered instanceof TheCleanupAsShown) {
            $stack = $this->stack();
            $this->answered = $this->storage->resume($stack->id())->either(
                held: fn(Session $session): TheCleanupAsShown => $this->cleaning->cleanup($stack, $session)->either(
                    said: fn(TheCleanup $cleanup): TheCleanupAsShown => new HowCleanupReads()->these($cleanup, $this->clock->now()),
                    met: $this->lettingGoIfRefused($stack, $session, new HowCleanupReads()->met(...)),
                ),
                notHeld: static fn(): TheCleanupAsShown => new HowCleanupReads()->signedOut(),
            );
        }

        return $this->answered;
    }
}
