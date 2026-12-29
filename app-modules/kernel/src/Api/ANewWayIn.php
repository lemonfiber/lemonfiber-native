<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** What a reset is asked with: whose password goes, whether a one-time code is wanted, and whether a device of theirs is lost. */
final readonly class ANewWayIn
{
    private function __construct(
        private SomebodyInTheHousehold $who,
        private WhetherACodeIsWanted $code = WhetherACodeIsWanted::Unwanted,
        private WhetherADeviceIsLost $device = WhetherADeviceIsLost::NoneLost,
    ) {}

    /** A new way in for them, with no code and no device lost. */
    public static function for(SomebodyInTheHousehold $who): self
    {
        return new self($who);
    }

    /** The same, as this says about a one-time code. */
    public function giving(WhetherACodeIsWanted $code): self
    {
        return new self($this->who, $code, $this->device);
    }

    /** The same, as this says about a lost device. */
    public function where(WhetherADeviceIsLost $device): self
    {
        return new self($this->who, $this->code, $device);
    }

    public function who(): SomebodyInTheHousehold
    {
        return $this->who;
    }

    public function code(): WhetherACodeIsWanted
    {
        return $this->code;
    }

    public function device(): WhetherADeviceIsLost
    {
        return $this->device;
    }
}
