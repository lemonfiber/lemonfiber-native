<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * Something the stack asks for that an install would leave with more than one service claiming it.
 *
 * Answering it is the wiring screen's: until somebody chooses, the ask is refused.
 */
final readonly class ACapabilityLeftContested
{
    private function __construct(private string $capability, private string $by, private PluginLines $claimants, private string $now, private bool $goesOn) {}

    /** The contest; a blank capability is refused. */
    public static function over(string $capability, string $by, PluginLines $claimants): self
    {
        if (trim($capability) === '') {
            throw PluginSaysNothing::about('capability');
        }

        return new self($capability, trim($by), $claimants, '', goesOn: false);
    }

    /** The contest over what this service fills until then, which either stops being asked or goes on as it was last told and takes no change. */
    public static function filledUntilThen(string $capability, string $by, PluginLines $claimants, string $now, bool $goesOn): self
    {
        $contest = self::over($capability, $by, $claimants);

        return new self($contest->capability, $contest->by, $claimants, trim($now), $goesOn);
    }

    /** The service that fills it until then, by what people call it, or empty where none does. */
    public function now(): string
    {
        return $this->now;
    }

    /** Whether what fills it goes on as it was last told while nobody chooses, and takes no change. */
    public function goesOn(): bool
    {
        return $this->goesOn;
    }

    /** What is asked for. */
    public function capability(): string
    {
        return $this->capability;
    }

    /** What asks for it, or empty. */
    public function by(): string
    {
        return $this->by;
    }

    /** Every service that would claim it. */
    public function claimants(): PluginLines
    {
        return $this->claimants;
    }
}
