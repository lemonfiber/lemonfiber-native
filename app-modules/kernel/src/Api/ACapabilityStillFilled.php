<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use function trim;

/**
 * A capability a plugin's service provides and another service goes on filling.
 *
 * The plugin's own does nothing for it until the operator chooses it.
 */
final readonly class ACapabilityStillFilled
{
    private function __construct(private Capability $capability, private string $filler, private string $candidate, private WhetherAFillerRuns $runs) {}

    /** The capability, the service that goes on filling it and the plugin's own, each by what people call it; a blank name is refused. */
    public static function by(Capability $capability, string $filler, string $candidate, WhetherAFillerRuns $runs): self
    {
        foreach (['filler' => $filler, 'candidate' => $candidate] as $side => $called) {
            if (trim($called) === '') {
                throw PluginSaysNothing::about($side);
            }
        }

        return new self($capability, trim($filler), trim($candidate), $runs);
    }

    /** What is filled. */
    public function capability(): Capability
    {
        return $this->capability;
    }

    /** The service that goes on filling it. */
    public function filler(): string
    {
        return $this->filler;
    }

    /** The plugin's service, which does nothing for it until it is chosen. */
    public function candidate(): string
    {
        return $this->candidate;
    }

    /** Whether the one that fills it runs now. */
    public function runs(): WhetherAFillerRuns
    {
        return $this->runs;
    }
}
