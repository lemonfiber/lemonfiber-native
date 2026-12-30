<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** What entering a secret came to, flattened for a template, never with its value. */
final readonly class TheSecretAsEnteredAsShown
{
    /**
     * @param string                       $secret      the secret, by its name
     * @param ALineToSay                   $whose       whose it is
     * @param bool                         $held        whether a value is held now
     * @param string                       $restarts    each service entering it restarted, listed
     * @param string                       $starts      each service held back it started, listed
     * @param list<AServiceWaitingAsShown> $waiting     each service still held back, with what it waits for
     * @param string                       $unrestarted why the services it restarts were not restarted, blank where they were
     * @param TheProofsOwedAsShown         $proofs      what the proofs owed the services it started came to
     * @param list<AMoveInPlaceAsShown>    $guards      each of lemonfiber's own guards it moved or could not
     * @param TheStepsUnsettledAsShown $unsettled each step after it that did not come through
     */
    public function __construct(
        public string $secret,
        public ALineToSay $whose,
        public bool $held,
        public string $restarts,
        public string $starts,
        public array $waiting,
        public string $unrestarted,
        public TheProofsOwedAsShown $proofs,
        public array $guards = [],
        public TheStepsUnsettledAsShown $unsettled = new TheStepsUnsettledAsShown(),
    ) {}
}
