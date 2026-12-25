<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\APartInFront;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Operator\Internal\ViewModels\APartInFrontAsShown;
use Modules\Operator\Internal\ViewModels\TheProofsOwedAsShown;

/**
 * What an act came to for the services it started for the first time, as the template draws it.
 *
 * Each service left running first, under the stack's reason, and each part
 * left running because its holder could not be checked; then each service
 * stopped again; then each part that could not be claimed, as stopped again
 * unless the stack names its service among those it could not stop again,
 * which is never said to be stopped; then each claim asked, as a connection;
 * then the proofs that did not hold, why any went unasked, and each proof
 * that held last.
 *
 * What was kept of the act is said only of an act that gave a value.
 */
final readonly class HowTheProofsOwedRead
{
    private function __construct(private string $kept) {}

    /** What a setting changed or a secret entered came to, which keeps the value given though a service is stopped again. */
    public static function afterAValueGiven(): self
    {
        return new self('plugins.proved.value_kept');
    }

    /** What a start or an update came to, which gave no value to keep. */
    public static function afterAStartOrAnUpdate(): self
    {
        return new self('');
    }

    public function came(WhatTheProofsOwedCameTo $proofs): TheProofsOwedAsShown
    {
        $notHeld = [];
        $held = [];

        foreach ($proofs->proved() as $proof) {
            $shown = new HowAProofReads()->one($proof);

            if ($proof->cameTo()->says() === WhatAProofSays::Passed) {
                $held[] = $shown;

                continue;
            }

            $notHeld[] = $shown;
        }

        $stopped = [];

        foreach ($proofs->stopped() as $service) {
            $stopped[] = $service->named();
        }

        return new TheProofsOwedAsShown(
            leftRunning: new HowServicesLeftRunningRead()->grouped($proofs->unstopped()),
            unchecked: $this->unchecked($proofs),
            stopped: $stopped,
            kept: $this->kept,
            unclaimed: $this->unclaimed($proofs),
            claimed: new HowAConnectionReads()->these($proofs->claims()->claimed()),
            notHeld: $notHeld,
            unasked: $proofs->unasked(),
            held: $held,
        );
    }

    /**
     * Each part left running because who holds it could not be checked.
     *
     * @return list<APartInFrontAsShown>
     */
    private function unchecked(WhatTheProofsOwedCameTo $proofs): array
    {
        $shown = [];

        foreach ($proofs->claims()->unchecked() as $part) {
            $shown[] = $this->part($part, 'plugins.proved.unchecked');
        }

        return $shown;
    }

    /**
     * Each part that could not be claimed: stopped again, unless the stack names its service among those it could not stop again.
     *
     * @return list<APartInFrontAsShown>
     */
    private function unclaimed(WhatTheProofsOwedCameTo $proofs): array
    {
        $shown = [];

        foreach ($proofs->claims()->unclaimed() as $part) {
            $shown[] = $this->part($part, $proofs->leftRunning($part->service()) ? 'plugins.proved.unclaimed_running' : 'plugins.proved.unclaimed_stopped');
        }

        return $shown;
    }

    /** One part, under the key for what became of it. */
    private function part(APartInFront $part, string $said): APartInFrontAsShown
    {
        return new APartInFrontAsShown(said: $said, service: $part->service()->named(), adapter: $part->adapter(), why: $part->why());
    }
}
