<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AServiceMark;
use Modules\Kernel\Api\TheMarksOnServices;
use Modules\Kernel\Api\TheWordsForSomethingElse;
use Modules\Operator\Internal\ViewModels\AServiceMarkedAsShown;

/** Each service the stack marked because a proof owed it did not hold, as every screen that shows the stack's services draws it. */
final readonly class HowAMarkReads
{
    /**
     * Each mark, every service left running first and then every service stopped again, each in the stack's order.
     *
     * @return list<AServiceMarkedAsShown>
     */
    public function these(TheMarksOnServices $marked): array
    {
        $running = [];
        $stopped = [];

        foreach ($marked as $mark) {
            if ($mark->isLeftRunning()) {
                $running[] = $this->one($mark);

                continue;
            }

            $stopped[] = $this->one($mark);
        }

        return [...$running, ...$stopped];
    }

    public function one(AServiceMark $mark): AServiceMarkedAsShown
    {
        return new AServiceMarkedAsShown(
            id: $mark->service(),
            name: $mark->service()->named(),
            leftRunning: $mark->isLeftRunning(),
            because: $mark->because(),
            heldBack: $mark->isHeldBack(),
            proofs: new HowAProofReads()->these($mark->proofs()),
            something: $mark->isSaidInSomethingElse() ? TheWordsForSomethingElse::SAID : '',
        );
    }
}
