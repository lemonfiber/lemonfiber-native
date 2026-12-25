<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use function array_search;
use function count;

use Modules\Kernel\Api\TheServicesLeftRunning;
use Modules\Operator\Internal\ViewModels\TheServicesLeftRunningAsShown;

/** Every service an act could not stop again, as the template draws it: under the reason the stack gave, in the order it first gave each reason, each named on its own. */
final readonly class HowServicesLeftRunningRead
{
    /** @return list<TheServicesLeftRunningAsShown> */
    public function grouped(TheServicesLeftRunning $unstopped): array
    {
        $reasons = [];
        $services = [];

        foreach ($unstopped as $service) {
            $found = array_search($service->because(), $reasons, strict: true);
            $at = $found === false ? count($reasons) : $found;
            $reasons[$at] = $service->because();
            $services[$at][] = $service->service()->named();
        }

        $grouped = [];

        foreach ($reasons as $at => $because) {
            $grouped[] = new TheServicesLeftRunningAsShown(because: $because, services: $services[$at]);
        }

        return $grouped;
    }
}
