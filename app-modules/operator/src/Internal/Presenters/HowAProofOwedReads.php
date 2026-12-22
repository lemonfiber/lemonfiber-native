<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\TheProofsOwed;
use Modules\Operator\Internal\ViewModels\AProofOwedAsShown;

/**
 * Each proof a plugin owes, as the rows a template draws: by its title and service, or by its id where its plugin declares neither.
 */
final readonly class HowAProofOwedReads
{
    /** @return list<AProofOwedAsShown> */
    public function these(TheProofsOwed $owed): array
    {
        $shown = [];

        foreach ($owed as $proof) {
            $shown[] = new AProofOwedAsShown(
                title: $proof->title() === '' ? $proof->proof() : $proof->title(),
                service: $proof->service(),
            );
        }

        return $shown;
    }
}
