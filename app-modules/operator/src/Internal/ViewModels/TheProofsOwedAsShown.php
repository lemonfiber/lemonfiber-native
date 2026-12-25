<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What an act came to for the services it started for the first time, flattened for a template, in the order it is drawn. */
final readonly class TheProofsOwedAsShown
{
    /**
     * @param list<TheServicesLeftRunningAsShown> $leftRunning each service it could not stop again, under the stack's reason
     * @param list<APartInFrontAsShown>           $unchecked   each part left running because who holds it could not be checked
     * @param list<string>                        $stopped     each service stopped again
     * @param string                              $kept        the catalogue key for what was kept of the act though they were stopped, or empty
     * @param list<APartInFrontAsShown>           $unclaimed   each part that could not be claimed, stopped again or still running
     * @param list<AConnectionAsShown>            $claimed     each claim asked of the part in front of a service, as a connection
     * @param list<AProofAsShown>                 $notHeld     each proof that did not hold, could not conclude or was not asked
     * @param string                              $unasked     why the proofs could not be asked or kept, in the stack's words, or empty
     * @param list<AProofAsShown>                 $held        each proof that held
     */
    public function __construct(
        public array $leftRunning,
        public array $unchecked,
        public array $stopped,
        public string $kept,
        public array $unclaimed,
        public array $claimed,
        public array $notHeld,
        public string $unasked,
        public array $held,
    ) {}

    /** An act that started nothing, so came to nothing for any service. */
    public static function none(): self
    {
        return new self(leftRunning: [], unchecked: [], stopped: [], kept: '', unclaimed: [], claimed: [], notHeld: [], unasked: '', held: []);
    }

    /** Whether any proof was asked, or could not be, so the proofs have a heading. */
    public function asksAnything(): bool
    {
        return $this->notHeld !== [] || $this->unasked !== '' || $this->held !== [];
    }
}
