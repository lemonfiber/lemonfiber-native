<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use Modules\Kernel\Api\WhatAnAutomationRuns;
use Modules\Stacks\Api\AStacksScreen;

/** The screen that details an automation's row of What the automation is doing, where its row opens one. */
final readonly class WhereAnAutomationsRowLeads
{
    public static function from(WhatAnAutomationRuns $kind): ?AStacksScreen
    {
        return match ($kind) {
            WhatAnAutomationRuns::CrossSeed => AStacksScreen::CrossSeed,
            WhatAnAutomationRuns::Announce => AStacksScreen::Announce,
            WhatAnAutomationRuns::PlaybackStats => AStacksScreen::PlaybackStats,
            WhatAnAutomationRuns::Metrics => AStacksScreen::Metrics,
            WhatAnAutomationRuns::Cleanup => AStacksScreen::Cleanup,
            WhatAnAutomationRuns::QualitySync, WhatAnAutomationRuns::Something => null,
        };
    }

    /** @return list<AStacksScreen> */
    public static function everyScreen(): array
    {
        $screens = [];

        foreach (WhatAnAutomationRuns::cases() as $kind) {
            $screen = self::from($kind);

            if ($screen instanceof AStacksScreen) {
                $screens[] = $screen;
            }
        }

        return $screens;
    }
}
