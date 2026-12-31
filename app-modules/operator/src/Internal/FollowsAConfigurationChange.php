<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\Job;
use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\Session;
use Modules\Kernel\Api\Stack;
use Modules\Kernel\Api\WhereTheChangeStands;
use Modules\Kernel\Api\WhetherToWait;
use Modules\Kernel\Api\WhyTheWorkEnded;
use Modules\Operator\Internal\Presenters\HowAChangeReads;
use Modules\Operator\Internal\Presenters\HowALandingReads;
use Modules\Operator\Internal\ViewModels\HowTheLandingWent;
use Modules\Operator\Internal\ViewModels\WhatAChangeTurnedOutToBe;

/**
 * Following a change to the configuration the stack took on as a job, to its end.
 *
 * It may run a long while where it lets the downloads land first. Another
 * setting may be opened and changed meanwhile; the change is drawn on the row
 * it is of, and on no other, until that row is asked about again.
 *
 * The screen that uses it takes {@see \Modules\Kernel\Api\Adjusting} as
 * `$adjusting`, holds the review as `$proposed`, follows the job through
 * {@see FollowsAJob} for {@see ASettingChangeFollowed::InTheConfiguration}, and
 * answers that case's hook through {@see whatTheLandingCameTo()}.
 */
trait FollowsAConfigurationChange
{
    /** The setting a change the stack took on as a job is for, while one is followed. */
    public string $landingOn = '';

    /** Whether that change lets the downloads land first. */
    public WhetherToWait $landingLets = WhetherToWait::GoAheadNow;

    /** The change the stack took on as a job, as the row it changes draws it, asked once per frame. */
    public function landing(): HowTheLandingWent
    {
        $report = $this->whatBecameOfTheJob(ASettingChangeFollowed::InTheConfiguration);

        return $report instanceof HowTheLandingWent ? $report : new HowALandingReads()->nothingWaits();
    }

    /** Hold this review for a yes where it takes one and none waits already. */
    abstract protected function mayBeAgreedTo(WhereTheChangeStands $stands): void;

    /** Read again what a change may have moved. */
    abstract protected function readAgainAfterAChange(): void;

    /** What the job came to, on the row it changes; once it is over, what the screen read is read again. */
    protected function whatTheLandingCameTo(Stack $stack, Session $session, Job $job): HowTheLandingWent
    {
        $key = $this->landingOn;
        $letting = $this->landingLets;
        $reads = new HowALandingReads();
        $came = $this->adjusting->whatBecameOf($stack, $session, $job)->either(
            stillRunning: static fn(): HowTheLandingWent => $reads->underway($key, $letting),
            done: function (WhereTheChangeStands $stands) use ($key, $reads): HowTheLandingWent {
                $this->mayBeAgreedTo($stands);

                return $reads->made($key, $stands);
            },
            ended: static fn(?WhyTheWorkEnded $why): HowTheLandingWent => $reads->ended($key, $why),
            met: function (Obstacle $why) use ($stack, $session, $key, $reads): HowTheLandingWent {
                $this->letGoOfTheSession($why, $stack, $session);

                return $reads->met($key, $why);
            },
            moved: static fn(): HowTheLandingWent => $reads->moved($key),
        );

        if (! $came->stands->isWorking()) {
            $this->readAgainAfterAChange();
        }

        return $came;
    }

    /** Forget the job followed for the configuration once it has ended, so what it came to is not drawn over what is asked next. */
    private function putAwayWhatEnded(): void
    {
        if (! $this->awaitsAnOutcome(ASettingChangeFollowed::InTheConfiguration)) {
            $this->forget(ASettingChangeFollowed::InTheConfiguration);
        }
    }

    /** Follow the job the stack took the change on as, leaving the review it was agreed from on its row. */
    private function followTheChange(Job $job, string $key, WhetherToWait $letting): WhatAChangeTurnedOutToBe
    {
        $this->follow($job, ASettingChangeFollowed::InTheConfiguration);
        $this->landingOn = $key;
        $this->landingLets = $letting;
        $this->reported(new HowALandingReads()->underway($key, $letting), ASettingChangeFollowed::InTheConfiguration);

        return $this->proposed ?? new HowAChangeReads()->nothingOpen();
    }
}
