<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/** A few of the core's settings, flattened for a template. */
final readonly class AFewOfTheCoresSettingsShown
{
    /**
     * @param HowTheReadingWent          $went     whether the settings came back, or what stood in the way
     * @param list<AStackSettingAsShown> $settings each of the few the stack lists, in its order
     */
    public function __construct(public HowTheReadingWent $went, public array $settings = []) {}
}
