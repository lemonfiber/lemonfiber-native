<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AnInvitation;
use Modules\Kernel\Api\HowASignOutWent;
use Modules\Operator\Internal\ViewModels\WhereTheyWereSignedOutAsShown;

/** Where a reset signs somebody out, or would, as the operator reads it. */
final readonly class HowSigningOutReads
{
    /** By how it went at each place, or together where nothing was done yet. */
    public function of(AnInvitation $reset): WhereTheyWereSignedOutAsShown
    {
        $would = [];
        $signedOut = [];
        $stillIn = [];
        $notKnown = [];

        foreach ($reset->signedOut() as $place) {
            if ($reset->wasRehearsed()) {
                $would[] = $place->said();

                continue;
            }

            match ($place->went()) {
                HowASignOutWent::SignedOut => $signedOut[] = $place->said(),
                HowASignOutWent::StillSignedIn => $stillIn[] = $place->said(),
                HowASignOutWent::NotKnown, HowASignOutWent::Something => $notKnown[] = $place->said(),
            };
        }

        return new WhereTheyWereSignedOutAsShown($would, $signedOut, $stillIn, $notKnown);
    }
}
