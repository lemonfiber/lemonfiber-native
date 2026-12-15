<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Screens;

use Modules\Connection\Api\LetsGoOfARefusedSession;
use Modules\Design\Api\WritesItsTaps;
use Modules\Kernel\Api\Clock;
use Modules\Kernel\Api\Concealed;
use Modules\Kernel\Api\CrossSeeding;
use Modules\Kernel\Api\HearingTheJobs;
use Modules\Kernel\Api\ItsContent;
use Modules\Kernel\Api\SecureStorage;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\TheAppsSettings;
use Modules\Kernel\Api\TheCrossSeeding;
use Modules\Kernel\Api\WhatItShowsDoes;
use Modules\Operator\Internal\AwaitsAnOutcome;
use Modules\Operator\Internal\NamesTheWordsItDraws;
use Modules\Operator\Internal\OffersTheAppsSettings;
use Modules\Operator\Internal\Presenters\HowCrossSeedingReads;
use Modules\Operator\Internal\SearchesForCrossSeeds;
use Modules\Operator\Internal\ViewModels\CrossSeedingAsShown;
use Modules\Wayfinding\Api\Screens\AsksTheStackAgain;
use Modules\Wayfinding\Api\Screens\DrawsItsTemplate;
use Modules\Wayfinding\Api\TheWayAround;
use Modules\Wayfinding\Api\WhatItListensWith;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;

/**
 * Cross-seeding: where it stands, its proof, the torrent client's credential, each indexer's, the last pass and each match under its decision, with a dry run, a pass that adds and the proof offered, to the operator alone.
 */
#[Lazy]
#[Concealed]
#[ItsContent(WhatItShowsDoes::ChangesOnItsOwn)]
final class WhatCrossSeedingFound extends NativeComponent implements AwaitsAnOutcome
{
    use WritesItsTaps;
    use AsksTheStackAgain;
    use OffersTheAppsSettings;
    use LetsGoOfARefusedSession;
    use DrawsItsTemplate;
    use NamesTheWordsItDraws;
    use SearchesForCrossSeeds, FindsItsWayAround {
        SearchesForCrossSeeds::letGoOfWhatElseItHears insteadof FindsItsWayAround;
    }

    public const string TEMPLATE = 'operator::what-cross-seeding-found';

    /** Cross-seeding, once the frame has asked or a search or a proof has answered. */
    public ?CrossSeedingAsShown $answered = null;

    public function __construct(
        private readonly CrossSeeding $seeding,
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

    /** Cross-seeding, asked once. */
    public function answer(): CrossSeedingAsShown
    {
        if (! $this->answered instanceof CrossSeedingAsShown) {
            $stack = $this->stack();
            $this->answered = $this->storage->resume($stack->id())->either(
                held: fn(Session $session): CrossSeedingAsShown => $this->seeding->crossSeeding($stack, $session)->either(
                    said: fn(TheCrossSeeding $seeding): CrossSeedingAsShown => new HowCrossSeedingReads()->these($seeding, $this->clock->now()),
                    met: $this->lettingGoIfRefused($stack, $session, new HowCrossSeedingReads()->met(...)),
                ),
                notHeld: static fn(): CrossSeedingAsShown => new HowCrossSeedingReads()->signedOut(),
            );
        }

        return $this->answered;
    }
}
