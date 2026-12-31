<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** A reset somebody said yes to, having been shown where it signs the person out where a device is lost. */
final readonly class ANewWayInAgreed
{
    private function __construct(private ANewWayIn $asked) {}

    /** One for no lost device, which nothing is rehearsed for; one for a lost device is refused. */
    public static function plainly(ANewWayIn $asked): self
    {
        if ($asked->device() === WhetherADeviceIsLost::Lost) {
            throw ResetWasNotShown::forALostDevice();
        }

        return new self($asked);
    }

    /** One for a lost device, after the rehearsal that said what it does at each place. */
    public static function after(ANewWayIn $asked, AnInvitation $shown): self
    {
        if (! $shown->wasRehearsed()) {
            throw ResetWasNotShown::becauseItWasCarriedOut();
        }

        if ($shown->toHand()->name() !== $asked->who()->name()) {
            throw ResetWasNotShown::forSomebodyElse();
        }

        return new self($asked);
    }

    /** One for a lost device whose rehearsal the stack refused, saying what a yes still does; one for no lost device is refused. */
    public static function havingReadTheRefusal(ANewWayIn $asked): self
    {
        if ($asked->device() === WhetherADeviceIsLost::NoneLost) {
            throw ResetWasNotShown::forNoLostDevice();
        }

        return new self($asked);
    }

    public function asked(): ANewWayIn
    {
        return $this->asked;
    }
}
