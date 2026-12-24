<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Whether a yes may be given to an install or update: every change it makes, every image it pins, when each of its recipes runs and every placeholder of each file an update reships is said in words this app has. */
final readonly class AYesBesideAnInstall
{
    public static function isOffered(APluginInstall $install, AFileReshipped ...$reshipping): bool
    {
        return $install->changes()->areOffered()
            && $install->would()->images()->areOffered()
            && $install->would()->recipes()->areOffered()
            && TheFilesReshipped::these(...$reshipping)->areOffered();
    }
}
