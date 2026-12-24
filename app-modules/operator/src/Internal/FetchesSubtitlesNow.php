<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\ASubtitledItem;
use Modules\Kernel\Api\CuratorId;
use Modules\Kernel\Api\FetchingSubtitles;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\KindOfTitle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\TheSubtitleFinder;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Operator\Internal\Presenters\HowTheSubtitlesRead;
use Modules\Operator\Internal\ViewModels\TheRunTurnedOutToBe;
use Modules\Operator\Internal\ViewModels\TheSubtitlesAsShown;
use Native\Mobile\Edge\NativeComponent;

/**
 * Fetching subtitles now, for every item missing a language or for one, and running the wiring proof, from the subtitle finder's screen: each followed to its end, and the finder as the stack then answers it.
 *
 * Only an item the screen's reading lists can be fetched for. The screen
 * that uses it takes {@see \Modules\Kernel\Api\FindingSubtitles} as a private
 * `$finding`, {@see \Modules\Kernel\Api\SecureStorage} as a private `$storage`
 * and {@see \Modules\Kernel\Api\Clock} as a private `$clock`, and holds its
 * reading as a public `$answered`.
 *
 * @phpstan-require-extends NativeComponent
 */
trait FetchesSubtitlesNow
{
    /** @use AsksWorkOfWhatItShows<TheSubtitleFinder> */
    use AsksWorkOfWhatItShows;

    /** Fetch now for every item missing a wanted language; nothing is sent while a fetch or a proof runs. */
    public function fetchEveryMissing(): void
    {
        $this->sending(FetchingSubtitles::Fetch, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->finding->fetchEveryMissing($stack, $session));
    }

    /** Fetch now for one item the reading lists, by its key; one it does not list, or one filed as a kind this app has no word for, asks nothing. */
    public function fetchFor(string $item): void
    {
        foreach ($this->answer()->missing as $missing) {
            if ($missing->item->key === $item) {
                $subtitled = ASubtitledItem::whole(KindOfTitle::from($missing->item->filedAs), CuratorId::given($missing->item->id));

                if ($subtitled->isOffered()) {
                    $this->sending(FetchingSubtitles::Fetch, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->finding->fetchFor($stack, $session, $subtitled));
                }

                return;
            }
        }
    }

    /** Run the wiring proof; nothing is sent while a fetch or a proof runs. */
    public function prove(): void
    {
        $this->sending(FetchingSubtitles::Prove, fn(Stack $stack, Session $session): WhatBecameOfTheWork => $this->finding->prove($stack, $session));
    }

    /** The subtitle finder, as the screen reads it. */
    abstract public function answer(): TheSubtitlesAsShown;

    protected function whatTheJobCameTo(Stack $stack, Session $session, Job $job): TheRunTurnedOutToBe
    {
        return $this->workShown($this->finding->whatBecameOf($stack, $session, $job), $stack, $session);
    }

    /** @param TheSubtitleFinder $reading */
    protected function nowShowing(object $reading): void
    {
        $this->answered = new HowTheSubtitlesRead()->these($reading, $this->clock->now());
    }
}
