<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** Picking a few of the core's settings out of a listing, for an enum whose cases are the names the stack keeps them under. */
trait PicksItsFewSettings
{
    /** Those of the few a listing holds, in the order it lists them. */
    public static function in(TheSettingsRead $read): TheSettingsRead
    {
        $found = [];

        foreach ($read as $setting) {
            if (self::tryFrom($setting->name()) instanceof self) {
                $found[] = $setting;
            }
        }

        return TheSettingsRead::these(...$found);
    }
}
