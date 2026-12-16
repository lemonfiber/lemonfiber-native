<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\CountingWhatIsPlayed;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\ThePlaybackCounted;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Operator\Internal\Presenters\HowPlaybackCountingReads;
use Modules\Operator\Internal\ViewModels\TheRunTurnedOutToBe;
use Native\Mobile\Edge\NativeComponent;

/**
 * Filling in what was played before the recorder heard it, and running its proof, from the playback screen, with counting as the stack then answers it.
 *
 * The screen that uses it takes {@see \Modules\Kernel\Api\CountingPlayback}
 * as a private `$counting`, {@see \Modules\Kernel\Api\SecureStorage} as a
 * private `$storage` and {@see \Modules\Kernel\Api\Clock} as a private
 * `$clock`, and holds its reading as a public `$answered`.
 *
 * @phpstan-require-extends NativeComponent
 */
trait CountsWhatIsPlayed
{
    /** @use AsksWorkOfWhatItShows<ThePlaybackCounted> */
    use AsksWorkOfWhatItShows;

    /** Fill in what the media server reports was played before the recorder heard it. */
    public function backfill(): void
    {
        $this->sending(CountingWhatIsPlayed::Backfill, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->counting->backfill($stack, $session));
    }

    /** Read the play recorded last back from the media server. */
    public function prove(): void
    {
        $this->sending(CountingWhatIsPlayed::Prove, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->counting->prove($stack, $session));
    }

    protected function whatTheJobCameTo(Stack $stack, Session $session, Job $job): TheRunTurnedOutToBe
    {
        return $this->workShown($this->counting->whatBecameOf($stack, $session, $job), $stack, $session);
    }

    /** @param ThePlaybackCounted $reading */
    protected function nowShowing(object $reading): void
    {
        $this->answered = new HowPlaybackCountingReads()->these($reading, $this->clock->now());
    }
}
