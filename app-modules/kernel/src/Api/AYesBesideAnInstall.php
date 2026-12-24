<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Whether a yes may be given to an install or update: every change it makes, every image it pins and when each of its recipes runs is said in words this app has. */
final readonly class AYesBesideAnInstall
{
    public static function isOffered(APluginInstall $install): bool
    {
        return $install->changes()->areOffered()
            && $install->would()->images()->areOffered()
            && $install->would()->recipes()->areOffered();
    }
}
