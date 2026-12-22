<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\TheCredentialGrants;
use Modules\Kernel\Api\TheGrantsEnded;
use Modules\Operator\Internal\TheNamesOfYours;
use Modules\Operator\Internal\ViewModels\ACredentialNotGrantedAsShown;
use Modules\Operator\Internal\ViewModels\AGrantEndedAsShown;

/**
 * The grants an act ended or would end, and the credentials a plugin was not granted, as every screen that shows a plugin's grants draws them.
 */
final readonly class HowGrantsEndedRead
{
    public function __construct(private TheNamesOfYours $names) {}

    /** @return list<AGrantEndedAsShown> */
    public function ended(TheGrantsEnded $ended): array
    {
        $shown = [];

        foreach ($ended as $end) {
            $grant = $end->grant();
            $shown[] = new AGrantEndedAsShown(
                carries: new HowAGrantedCredentialReads($this->names)->of($grant),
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
                carries: new HowAGrantedCredentialReads($this->names)->of($grant),
                fills: $grant->fills(),
            );
        }

        return $shown;
    }
}
