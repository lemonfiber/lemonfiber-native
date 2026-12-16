<?php

declare(strict_types=1);

namespace Modules\Household\Internal\Presenters;

use Modules\Household\Internal\ViewModels\ALineAsShown;
use Modules\Household\Internal\ViewModels\APlayAsShown;
use Modules\Household\Internal\ViewModels\HowLongAgoAsShown;
use Modules\Household\Internal\ViewModels\WhatTheyTurnedOutToHaveWatched;
use Modules\Kernel\Api\APlayTheyWatched;
use Modules\Kernel\Api\HowLongAgo;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\WhatTheyWatched;

/**
 * A member's own viewing history, in plain words: what, how long ago, and how far through.
 */
final readonly class HowWhatTheyWatchedReads
{
    private const string FINISHED = 'household.watched.got.finished';

    private const string PARTLY = 'household.watched.got.partly';

    private const string UNKNOWN = 'household.watched.got.unknown';

    private const string SEASON_AND_EPISODE = 'household.watched.season_and_episode';

    private const string EPISODE = 'household.watched.episode';

    private const string UNNUMBERED = 'household.watched.unnumbered';

    public function __construct(private Instant $now) {}

    /** The stack answered. */
    public function these(WhatTheyWatched $watched): WhatTheyTurnedOutToHaveWatched
    {
        $plays = [];

        foreach ($watched->plays() as $play) {
            $plays[] = $this->play($play);
        }

        return WhatTheyTurnedOutToHaveWatched::these(
            $watched->kept(),
            $watched->begins()->either(
                at: $this->ago(...),
                unsaid: static fn(): HowLongAgoAsShown => new HowLongAgoAsShown('', 0),
            ),
            $plays,
        );
    }

    /** It did not, and this is what the member met. */
    public function met(Obstacle $why): WhatTheyTurnedOutToHaveWatched
    {
        return WhatTheyTurnedOutToHaveWatched::somethingStopped($why);
    }

    /** This device holds no session for that stack, so nothing was asked. */
    public function signedOut(): WhatTheyTurnedOutToHaveWatched
    {
        return WhatTheyTurnedOutToHaveWatched::theSessionEnded();
    }

    private function play(APlayTheyWatched $play): APlayAsShown
    {
        return new APlayAsShown(
            $play->title(),
            $play->series(),
            $play->placed(
                unnumbered: static fn(): ALineAsShown => new ALineAsShown(self::UNNUMBERED, ['title' => $play->title()]),
                alone: static fn(int $episode): ALineAsShown => new ALineAsShown(self::EPISODE, ['episode' => $episode, 'title' => $play->title()]),
                numbered: static fn(int $season, int $episode): ALineAsShown => new ALineAsShown(self::SEASON_AND_EPISODE, ['season' => $season, 'episode' => $episode, 'title' => $play->title()]),
            ),
            $this->ago($play->watched()),
            $play->got()->either(
                finished: static fn(): ALineAsShown => new ALineAsShown(self::FINISHED, []),
                partly: static fn(int $percent): ALineAsShown => new ALineAsShown(self::PARTLY, ['percent' => $percent]),
                unknown: static fn(): ALineAsShown => new ALineAsShown(self::UNKNOWN, []),
            ),
        );
    }

    private function ago(Instant $then): HowLongAgoAsShown
    {
        $ago = HowLongAgo::since($then, $this->now);

        return new HowLongAgoAsShown($ago->saidOnTheScreen(), $ago->howManySince($then, $this->now));
    }
}
