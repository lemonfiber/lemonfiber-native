<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What the proofs owed the services an act started came to, flattened for a template, in the order it is drawn. */
final readonly class TheProofsOwedAsShown
{
    /**
     * @param list<TheServicesLeftRunningAsShown> $leftRunning each service still running though a proof owed it did not hold, under the stack's reason
     * @param list<string>                        $stopped     each service stopped again because a proof owed it did not hold
     * @param list<AProofAsShown>                 $notHeld     each proof that did not hold, could not conclude or was not asked
     * @param string                              $unasked     why the proofs could not be asked or kept, in the stack's words, or empty
     * @param list<AProofAsShown>                 $held        each proof that held
     */
    public function __construct(
        public array $leftRunning,
        public array $stopped,
        public array $notHeld,
        public string $unasked,
        public array $held,
    ) {}

    /** Whether there is anything about the proofs to draw. */
    public function saysAnything(): bool
    {
        return $this->leftRunning !== [] || $this->stopped !== [] || $this->notHeld !== [] || $this->unasked !== '' || $this->held !== [];
    }
}
