<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\Services;
use Modules\Kernel\Api\WhatAStopReaches;
use Modules\Operator\Internal\ViewModels\WhatIsComingDownAsShown;
use Native\Mobile\Edge\NativeComponent;

/**
 * What is still coming down in the services an act stops, asked once what it would do is in front of the operator: a plugin's install, update or removal, a start that installs parts, or a switch of forms.
 *
 * Asked on a frame after the one that read what it would do, and before the yes
 * is offered. Where the act stops nothing, nothing is asked: a question naming
 * no service is one about the whole stack.
 *
 * @phpstan-require-extends NativeComponent
 */
trait SaysWhatAnActInterrupts
{
    use SaysWhatAStopWouldInterrupt;

    /** What the act on the screen stops, where it stops anything. Public, as a screen's state is. */
    public ?WhatAStopReaches $stopping = null;

    /** Whether the question waits for the next frame, because what it would do was read on this one. */
    public bool $stoppingWaits = false;

    /** What the act would interrupt, or null where it stops nothing or a later frame asks. */
    public function whatItInterrupts(): ?WhatIsComingDownAsShown
    {
        $stopping = $this->stopping;

        if (! $stopping instanceof WhatAStopReaches || $this->comingDown instanceof WhatIsComingDownAsShown) {
            return $this->comingDown;
        }

        if ($this->stoppingWaits) {
            $this->stoppingWaits = false;
            $this->readsItsStack();
        }

        if ($this->mayReadItsStack()) {
            $this->askWhatComesDownInside($stopping, $this->storage, $this->interrupting);
        }

        return $this->comingDown;
    }

    /** Whether what the act would interrupt is still to be asked, so its yes is not offered yet. */
    public function stillAsksWhatItInterrupts(): bool
    {
        return $this->stopping instanceof WhatAStopReaches && ! $this->comingDown instanceof WhatIsComingDownAsShown;
    }

    /** Hold the services the act on the screen stops, to be asked about on the next frame, or none where it stops nothing or none is on the screen. */
    private function holdWhatItStops(Services $services): void
    {
        $this->comingDown = null;
        $this->stoppingWaits = true;
        $this->stopping = $services->isEmpty() ? null : WhatAStopReaches::theServices(...$services);
    }
}
