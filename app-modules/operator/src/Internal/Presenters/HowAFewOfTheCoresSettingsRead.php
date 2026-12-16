<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\Obstacle;
use Modules\Kernel\Api\TheServicesSettings;
use Modules\Kernel\Api\WhoseASettingIs;
use Modules\Operator\Internal\AFewOfTheCoresSettings;
use Modules\Operator\Internal\ViewModels\AFewOfTheCoresSettingsShown;
use Modules\Operator\Internal\ViewModels\HowTheReadingWent;

/**
 * How a few of the core's settings read: each with its value where the operator set one, or that it is at the stack's default, with that default's value where the stack sends one.
 */
final readonly class HowAFewOfTheCoresSettingsRead
{
    public function __construct(private AFewOfTheCoresSettings $few) {}

    /** The few, out of everything the stack lists. */
    public function these(TheServicesSettings $settings): AFewOfTheCoresSettingsShown
    {
        return new AFewOfTheCoresSettingsShown(
            HowTheReadingWent::itCameBack(),
            new HowASettingIsShown(WhoseASettingIs::theCores())->settings($this->few->in($settings->settings())),
        );
    }

    /** This phone holds no session for the stack. */
    public function signedOut(): AFewOfTheCoresSettingsShown
    {
        return new AFewOfTheCoresSettingsShown(HowTheReadingWent::theSessionEnded());
    }

    /** What stood in the way of reading the settings. */
    public function met(Obstacle $why): AFewOfTheCoresSettingsShown
    {
        return new AFewOfTheCoresSettingsShown(HowTheReadingWent::somethingStopped($why));
    }
}
