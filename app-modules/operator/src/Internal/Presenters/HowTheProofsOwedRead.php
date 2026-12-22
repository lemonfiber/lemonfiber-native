<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use function array_search;
use function count;

use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Kernel\Api\WhatAProofSays;
use Modules\Kernel\Api\WhatTheProofsOwedCameTo;
use Modules\Operator\Internal\ViewModels\TheProofsOwedAsShown;
use Modules\Operator\Internal\ViewModels\TheServicesLeftRunningAsShown;

/**
 * What the proofs owed the services an act started came to, as the template draws it.
 *
 * Each service left running first, under the stack's reason; then each
 * service stopped again beside the proofs that did not hold; then why any
 * went unasked; and each proof that held last.
 */
final readonly class HowTheProofsOwedRead
{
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
            leftRunning: $this->leftRunning($proofs->unstopped()),
            stopped: $stopped,
            notHeld: $notHeld,
            unasked: $proofs->unasked(),
            held: $held,
        );
    }

    /**
     * Each service left running, under the reason the stack gave, in the order it first gave each reason.
     *
     * @return list<TheServicesLeftRunningAsShown>
     */
    private function leftRunning(TheServicesLeftRunning $unstopped): array
    {
        $reasons = [];
        $services = [];

        foreach ($unstopped as $service) {
            $found = array_search($service->because(), $reasons, strict: true);
            $at = $found === false ? count($reasons) : $found;
            $reasons[$at] = $service->because();
            $services[$at][] = $service->service()->named();
        }

        $grouped = [];

        foreach ($reasons as $at => $because) {
            $grouped[] = new TheServicesLeftRunningAsShown(because: $because, services: $services[$at]);
        }

        return $grouped;
    }
}
