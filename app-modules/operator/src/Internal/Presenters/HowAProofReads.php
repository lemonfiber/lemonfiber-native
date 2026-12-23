<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AProof;
use Modules\Kernel\Api\TheProofs;
use Modules\Operator\Internal\ViewModels\AProofAsShown;

/** A proof, what it asks and establishes, of which service, and what it came to, as every screen that draws one draws it. */
final readonly class HowAProofReads
{
    /**
     * Each proof, in the stack's order.
     *
     * @return list<AProofAsShown>
     */
    public function these(TheProofs $proofs): array
    {
        $shown = [];

        foreach ($proofs as $proof) {
            $shown[] = $this->one($proof);
        }

        return $shown;
    }

    public function one(AProof $proof): AProofAsShown
    {
        $said = [];

        foreach ($proof->cameTo()->said() as $line) {
            $said[] = $line;
        }

        return new AProofAsShown(
            establishes: $proof->establishes(),
            asks: $proof->asks(),
            why: $proof->why(),
            cameToSaid: $proof->cameTo()->says()->saidOnTheScreen(),
            said: $said,
            of: $proof->service(),
        );
    }
}
