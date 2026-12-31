<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/**
 * A run the operator agreed to put back, having been shown what goes with it.
 *
 * {@see PuttingARunBack::putBack()} takes one of these and nothing else, and
 * the only way to make one is from {@see ARunToPutBack} — the record's own
 * rows for that run. So a yes follows what the operator was shown, and a run
 * the record holds nothing of, or one it says cannot go back, has nothing to
 * agree to.
 *
 * It carries the stamp, because naming any change of a run names the whole run.
 * A run that deletes files is agreed to only against what the stack answered it
 * would delete, under the offer that answer named.
 */
final readonly class ARunAgreedTo
{
    private function __construct(private ARun $run, private AnOffer $offer) {}

    /** The run the record showed; one it holds nothing of, that cannot go back, or that deletes files nobody was shown, is refused. */
    public static function by(ARunToPutBack $shown): self
    {
        if (! $shown->goesBack() || $shown->deletesFiles()) {
            throw ThereIsNothingToAgreeTo::aRun($shown->run());
        }

        return new self($shown->run(), AnOffer::none());
    }

    /** The run the record showed, against what the stack answered putting it back would delete; an answer that takes no yes is refused. */
    public static function having(ARunToPutBack $shown, ARunPutBack $read): self
    {
        if (! $shown->goesBack() || ! $read->takesAYes()) {
            throw ThereIsNothingToAgreeTo::aRun($shown->run());
        }

        return new self($shown->run(), $read->offer());
    }

    /** The name of what was read before the yes, or none where nothing is deleted. */
    public function offer(): AnOffer
    {
        return $this->offer;
    }

    /** The run agreed to, by its stamp. */
    public function run(): ARun
    {
        return $this->run;
    }
}
