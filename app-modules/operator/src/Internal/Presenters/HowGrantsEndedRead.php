<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\TheCredentialGrants;
use Modules\Kernel\Api\TheGrantsEnded;
use Modules\Operator\Internal\ViewModels\ACredentialNotGrantedAsShown;
use Modules\Operator\Internal\ViewModels\AGrantEndedAsShown;

/**
 * The grants an act ended or would end, and the credentials a plugin was not granted, as every screen that shows a plugin's grants draws them.
 */
final readonly class HowGrantsEndedRead
{
    /** @return list<AGrantEndedAsShown> */
    public function ended(TheGrantsEnded $ended): array
    {
        $shown = [];

        foreach ($ended as $end) {
            $grant = $end->grant();
            $shown[] = new AGrantEndedAsShown(
                credential: $grant->credential(),
                whose: $grant->whose()->named(),
                plugin: $grant->plugin()->named(),
                fills: $grant->fills(),
                leaves: HowAGrantChangeReads::leaves($end->leaves()),
            );
        }

        return $shown;
    }

    /** @return list<ACredentialNotGrantedAsShown> */
    public function notGranted(TheCredentialGrants $declined): array
    {
        $shown = [];

        foreach ($declined as $grant) {
            $shown[] = new ACredentialNotGrantedAsShown(
                credential: $grant->credential(),
                whose: $grant->whose()->named(),
                fills: $grant->fills(),
                asks: HowAGrantReads::whoAsks($grant),
            );
        }

        return $shown;
    }
}
