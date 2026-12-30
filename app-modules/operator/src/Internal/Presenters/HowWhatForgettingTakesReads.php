<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AJobOnTheMachine;
use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\TheJobsOnTheMachine;
use Modules\Kernel\Api\WhatForgettingTakes;
use Modules\Operator\Internal\ViewModels\ARootAsShown;
use Modules\Operator\Internal\ViewModels\TheJobsAsShown;
use Modules\Operator\Internal\ViewModels\WhatForgettingTakesAsShown;

/** What removing everything lemonfiber keeps takes, and what holds it back, as an operator reads it. */
final readonly class HowWhatForgettingTakesReads
{
    public function this(WhatForgettingTakes $takes): WhatForgettingTakesAsShown
    {
        $services = [];

        foreach ($takes as $one) {
            foreach ($one as $where) {
                $services[] = new ARootAsShown(where: $where, what: $one->service()->named());
            }
        }

        return $takes->running()->either(
            told: fn(Services $running): WhatForgettingTakesAsShown => $this->with($takes, $services, $running, $running->isEmpty() ? 'stacks.forget.nothing_runs' : 'stacks.forget.still_runs'),
            untold: fn(): WhatForgettingTakesAsShown => $this->with($takes, $services, Services::none(), 'stacks.forget.running_untold'),
        );
    }

    /** Each job a removal that ran left on the machine and why, or that they could not be read; nothing said where none stayed. */
    public function stayed(TheJobsOnTheMachine $jobs): TheJobsAsShown
    {
        return $jobs->either(
            read: static function (AJobOnTheMachine ...$each): TheJobsAsShown {
                $stayed = [];

                foreach ($each as $job) {
                    if ($job->whyKept() !== '') {
                        $stayed[] = new ARootAsShown(where: $job->whyKept(), what: $job->what());
                    }
                }

                return new TheJobsAsShown($stayed === [] ? '' : 'stacks.forget.jobs_stayed', $stayed);
            },
            unread: static fn(): TheJobsAsShown => new TheJobsAsShown(),
        );
    }

    /** @param list<ARootAsShown> $services */
    private function with(WhatForgettingTakes $takes, array $services, Services $running, string $said): WhatForgettingTakesAsShown
    {
        $names = [];

        foreach ($running as $service) {
            $names[] = $service->named();
        }

        $jobs = $takes->jobs()->either(read: $this->jobs(...), unread: static fn(): TheJobsAsShown => new TheJobsAsShown());

        return new WhatForgettingTakesAsShown(
            services: $services,
            running: $names,
            runningSaid: $said,
            onlyBackups: new HowTheBackupsRead()->this($takes->onlyBackups()),
            noBackup: $takes->noBackup(),
            jobs: $jobs,
        );
    }

    private function jobs(AJobOnTheMachine ...$jobs): TheJobsAsShown
    {
        $shown = [];

        foreach ($jobs as $job) {
            $shown[] = new ARootAsShown(where: $job->whyKept() === '' ? $job->name() : $job->whyKept(), what: $job->what());
        }

        return new TheJobsAsShown($shown === [] ? 'stacks.forget.no_jobs' : 'stacks.forget.jobs', $shown);
    }
}
