<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

use Modules\Operator\Internal\Presenters\AgoAsShown;

/**
 * One announce channel, as drawn: its name, network and tracker, whether it is connected, and when it last delivered a line.
 */
final readonly class AChannelAsShown
{
    public function __construct(public string $name, public string $network, public string $tracker, public string $stateSaid, public string $tone, public AgoAsShown $lastLine) {}
}
