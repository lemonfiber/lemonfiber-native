<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

/** The jobs a screen changing settings follows: a change to the settings store, a change to the configuration the stack took on as a job, and a secret entered for a service held back. */
enum ASettingChangeFollowed
{
    use TellsTheJobsApart;

    case InTheStore;
    case InTheConfiguration;
    case TheSecret;
}
