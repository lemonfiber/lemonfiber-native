<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Kernel\Api\ServiceId;

/** A service the stack marked because a proof owed it did not hold, as the operator's screens draw it. */
final readonly class AServiceMarkedAsShown
{
    /**
     * @param ServiceId           $id          what the screen about it is opened by
     * @param string              $name        the service, by its name
     * @param bool                $leftRunning whether it is still running, because it could not be stopped again
     * @param string              $because     why it could not be stopped, in the stack's words; blank where it was stopped again or the stack did not say
     * @param bool                $heldBack    whether the stack held the proofs back from this sign-in
     * @param list<AProofAsShown> $proofs      each proof the mark names, with what it came to; none where held back
     * @param string              $something   the key said in place of where it stands, where the stack names that in a word this app has no word for; blank otherwise
     */
    public function __construct(
        public ServiceId $id,
        public string $name,
        public bool $leftRunning,
        public string $because,
        public bool $heldBack,
        public array $proofs,
        public string $something,
    ) {}
}
