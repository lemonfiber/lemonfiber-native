<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Closure;
use Modules\Kernel\Api\AnAction;
use Modules\Kernel\Api\ARefusalInItsWords;
use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhatBecameOfTheWork;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\Presenters\HowTheRunReads;
use Modules\Operator\Internal\ViewModels\TheRunTurnedOutToBe;
use Native\Mobile\Edge\NativeComponent;

/**
 * Work a screen asks of the stack about the one thing it shows, one at a time: a job followed to its end, or an answer given at once, and either way the thing as the stack then answers it.
 *
 * The screen that uses it takes {@see \Modules\Kernel\Api\SecureStorage} as a
 * private `$storage`, and draws what the stack answered through
 * {@see self::nowShowing()}.
 *
 * @template TReading of object
 *
 * @phpstan-require-extends NativeComponent
 */
trait AsksWorkOfWhatItShows
{
    /** @use FollowsOneJobAtATime<TheRunTurnedOutToBe> */
    use FollowsOneJobAtATime;

    /** What was asked last, by the action's name, while it runs and once it has answered. */
    public string $asked = '';

    /** Where the work asked has got to: not asked, still running, or what it came to. */
    public function howTheWorkGoes(): TheRunTurnedOutToBe
    {
        return $this->whatBecameOfTheJob();
    }

    /**
     * Draw what the stack answered of the thing this screen shows.
     *
     * @param TReading $reading
     */
    abstract protected function nowShowing(object $reading): void;

    protected function whileNoJobIsFollowed(): TheRunTurnedOutToBe
    {
        return new HowTheRunReads()->notAsked();
    }

    protected function withNoSessionHeld(): TheRunTurnedOutToBe
    {
        return new HowTheRunReads()->signedOut();
    }

    /**
     * Ask the stack for `$asked`; nothing is sent while other work this screen asked runs.
     *
     * @param Closure(Stack, Session): WhatBecameOfTheWork<TReading> $asking
     */
    private function sending(AnAction $asked, Closure $asking): void
    {
        if ($this->awaitsAnOutcome()) {
            return;
        }

        $this->asked = $asked->asked();
        $this->forget();
        $stack = $this->stack();
        $this->reported($this->storage->resume($stack->id())->either(
            held: fn(Session $session): TheRunTurnedOutToBe => $this->workShown($asking($stack, $session), $stack, $session),
            notHeld: $this->withNoSessionHeld(...),
        ));
    }

    /** @param WhatBecameOfTheWork<TReading> $became */
    private function workShown(WhatBecameOfTheWork $became, Stack $stack, Session $session): TheRunTurnedOutToBe
    {
        return $became->either(
            underway: function (Job $job): TheRunTurnedOutToBe {
                $this->follow($job);

                return new HowTheRunReads()->running();
            },
            answered: function (object $reading): TheRunTurnedOutToBe {
                $this->nowShowing($reading);

                return new HowTheRunReads()->answered();
            },
            ended: static fn(?WhyTheWorkEnded $why): TheRunTurnedOutToBe => new HowTheRunReads()->ended($why),
            refused: static fn(ARefusalInItsWords $why): TheRunTurnedOutToBe => new HowTheRunReads()->refused($why),
            met: function (Obstacle $why) use ($stack, $session): TheRunTurnedOutToBe {
                $this->letGoOfTheSession($why, $stack, $session);

                return new HowTheRunReads()->met($why);
            },
        );
    }
}
